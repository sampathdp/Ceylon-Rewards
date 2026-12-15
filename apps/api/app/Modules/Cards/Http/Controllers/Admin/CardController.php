<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Controllers\Admin;

use App\Modules\Cards\Actions\IssuePhysicalCard;
use App\Modules\Cards\Actions\ReplacePhysicalCard;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Http\Requests\CardActionRequest;
use App\Modules\Cards\Http\Requests\ListCardsRequest;
use App\Modules\Cards\Http\Resources\CardAdminResource;
use App\Modules\Cards\Http\Resources\CardAssignmentResource;
use App\Modules\Cards\Models\CardBatch;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Support\VerificationUrls;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationInvite;
use App\Shared\Database\Search;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class CardController
{
    private const WITH = [
        'membership:id,public_id,membership_number,customer_id', 'membership.customer:user_id,first_name,last_name',
        'replacedBy:id,public_id', 'batch:id,public_id,batch_code,organization_id', 'batch.organization:id,public_id,name',
    ];

    public function index(ListCardsRequest $request): AnonymousResourceCollection
    {
        $query = MembershipCard::query()->with(self::WITH)
            ->withExists(['invites as reserved' => static fn (Builder $q) => OrganizationInvite::whereHoldingCard($q)]);

        if (($status = $request->status()) !== null) {
            $query->where('status', $status->value);
        }
        if (($kind = $request->kind()) !== null) {
            $query->where('kind', $kind->value);
        }
        if (($batch = $request->batch()) !== null) {
            $query->whereIn('card_batch_id', CardBatch::query()->where('public_id', $batch)->select('id'));
        }
        if (($organization = $request->organization()) !== null) {
            $query->whereIn('card_batch_id', CardBatch::query()->select('id')
                ->whereIn('organization_id', Organization::query()->select('id')->where('public_id', $organization)));
        }
        if (($term = $request->search()) !== null) {
            $this->search($query, $term);
        }

        return CardAdminResource::collection($query->orderByDesc('id')->paginate($request->perPage())->withQueryString());
    }

    /** Counts per status for the card dashboard: one grouped query over the status index. */
    public function summary(): JsonResponse
    {
        Gate::authorize('viewAny', MembershipCard::class);

        $counts = MembershipCard::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $byStatus = [];
        foreach (CardStatus::cases() as $status) {
            $byStatus[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return response()->json(['data' => ['total' => array_sum($byStatus), 'by_status' => $byStatus]]);
    }

    /** Every holder this card has had, and every lifecycle event, newest first. */
    public function history(MembershipCard $card): JsonResponse
    {
        Gate::authorize('view', $card);

        $assignments = $card->assignments()->with('membership:id,public_id,membership_number')->orderByDesc('id')->limit(100)->get();
        $events = $card->events()->orderByDesc('id')->limit(100)->get();

        return response()->json(['data' => [
            'assignments' => CardAssignmentResource::collection($assignments)->resolve(),
            'events' => $events->map(static fn ($e): array => [
                'event' => $e->event->value, 'from_status' => $e->from_status?->value, 'to_status' => $e->to_status?->value,
                'reason' => $e->reason, 'at' => $e->created_at->toIso8601ZuluString(),
            ])->all(),
        ]]);
    }

    public function show(MembershipCard $card): CardAdminResource
    {
        Gate::authorize('view', $card);

        $card->loadExists(['invites as reserved' => static fn (Builder $q) => OrganizationInvite::whereHoldingCard($q)]);

        return new CardAdminResource($card->load(self::WITH));
    }

    /** Issues the physical card of a membership. The verification address is returned once and never stored. */
    public function issue(CardActionRequest $request, Membership $membership, IssuePhysicalCard $issue): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return $this->issued($issue($actor, $membership));
    }

    /** Replaces a card with a freshly minted one, or with a manufactured UNASSIGNED card when `replacement_card` is given. */
    public function replace(CardActionRequest $request, MembershipCard $card, ReplacePhysicalCard $replace): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $stock = null;
        if (($stockId = $request->replacementCard()) !== null) {
            Gate::authorize('assign', $card);
            $stock = MembershipCard::query()->where('public_id', $stockId)->first()
                ?? throw ProblemException::conflict('card_not_assignable', 'The replacement card was not found.');
        }

        return $this->issued($replace($actor, $card, $request->reason(), $stock));
    }

    /** @param  array{card: MembershipCard, token: string|null}  $issued */
    private function issued(array $issued): JsonResponse
    {
        $resource = new CardAdminResource($issued['card']->load(self::WITH));

        // A manufactured replacement already carries its printed URL: nothing new to reveal.
        if ($issued['token'] !== null) {
            $resource->additional(['verification' => [
                'qr_url' => VerificationUrls::qr($issued['token']),
                'nfc_url' => VerificationUrls::nfc($issued['token']),
                'note' => 'Shown once. The secret is stored only as a hash and cannot be displayed again.',
            ]]);
        }

        return $resource->response()->setStatusCode(201);
    }

    /**
     * Card number or membership number prefix, or the holder name or phone prefix. The secret
     * token is deliberately not searchable: it is only stored as a hash.
     *
     * @param  Builder<MembershipCard>  $query
     */
    private function search(Builder $query, string $term): void
    {
        $like = Search::escapeLike($term).'%';

        $query->where(static function (Builder $q) use ($like): void {
            $q->where('card_number', 'like', $like)
                ->orWhereIn('membership_id', Membership::query()->where('membership_number', 'like', $like)->select('id'))
                ->orWhereIn('membership_id', Membership::query()
                    ->join('customer_profiles', 'customer_profiles.user_id', '=', 'memberships.customer_id')
                    ->join('users', 'users.id', '=', 'memberships.customer_id')
                    ->where(static function (Builder $m) use ($like): void {
                        $m->where('customer_profiles.first_name', 'like', $like)->orWhere('customer_profiles.last_name', 'like', $like)->orWhere('users.phone', 'like', $like);
                    })->select('memberships.id'));
        });
    }
}
