<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers\Admin;

use App\Modules\Cards\Actions\AssignNextStockCard;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Actions\CreateMembership;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Http\Requests\ListMembershipsRequest;
use App\Modules\Membership\Http\Requests\StoreMembershipRequest;
use App\Modules\Membership\Http\Resources\MembershipAdminResource;
use App\Modules\Membership\Models\Membership;
use App\Shared\Database\Search;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

final class MembershipController
{
    /** Relations every response needs, loaded in a fixed number of queries. */
    public const WITH = ['plan:id,public_id,code,name', 'customer.user:id,public_id,email'];

    public function index(ListMembershipsRequest $request): AnonymousResourceCollection
    {
        $query = Membership::query()->with([...self::WITH, 'cards:id,membership_id,card_number,kind,status']);

        if (($status = $request->status()) !== null) {
            $query->where('status', $status->value);
        }
        if (($plan = $request->plan()) !== null) {
            $query->whereIn('membership_plan_id', static fn ($q) => $q->select('id')->from('membership_plans')->where('public_id', $plan));
        }
        if (($before = $request->expiresBefore()) !== null) {
            $query->where('expires_at', '<', Carbon::parse($before)->endOfDay());
        }
        if (($term = $request->search()) !== null) {
            $query->where(function ($q) use ($term): void {
                // Both columns are uniquely indexed, so a prefix match is an index range scan.
                $q->where('membership_number', 'like', Search::escapeLike(strtoupper($term)).'%')
                    ->orWhereIn('customer_id', static fn ($c) => $c->select('id')->from('users')
                        ->where('type', 'customer')->where('email', 'like', Search::escapeLike(mb_strtolower($term)).'%'));
            });
        }

        foreach ($request->sorts() as [$column, $direction]) {
            $query->orderBy($column, $direction);
        }
        $query->orderByDesc('id');

        return MembershipAdminResource::collection($query->paginate($request->perPage())->withQueryString());
    }

    public function show(Membership $membership): MembershipAdminResource
    {
        Gate::authorize('view', $membership);

        return new MembershipAdminResource($membership->load([
            ...self::WITH,
            'cards:id,membership_id,card_number,kind,status',
            'statusHistory' => static fn ($q) => $q->orderByDesc('id'),
            'renewals' => static fn ($q) => $q->orderByDesc('id'),
        ]));
    }

    public function store(StoreMembershipRequest $request, CreateMembership $create, AssignNextStockCard $assignCard): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $startsAt = $request->validated('starts_at');

        $membership = $create(
            $actor,
            $request->validated('customer_id'),
            $request->validated('plan_id'),
            is_string($startsAt) ? Carbon::parse($startsAt) : null,
            $request->validated('status', 'active') !== 'pending',
        );

        // A sale that is live now gets the next card from stock right away; a pending one gets it at activation.
        $card = $membership->status === MembershipStatus::Active ? $assignCard($actor, $membership) : null;
        $membership->refresh()->load([...self::WITH, 'cards:id,membership_id,card_number,kind,status']); // the card may have renumbered it

        return (new MembershipAdminResource($membership))->additional(['card_assignment' => self::cardAssignment($card)])
            ->response()->setStatusCode(201)
            ->header('Location', route('admin.memberships.show', $membership));
    }

    /**
     * What happened to the card on a sale, for the admin screen: which card was given, or that stock is empty.
     *
     * @param  array{outcome: string, card: MembershipCard|null}|null  $result
     * @return array{outcome: string, card_number: string|null}
     */
    public static function cardAssignment(?array $result): array
    {
        return [
            'outcome' => $result['outcome'] ?? 'not_applicable',
            'card_number' => ($result['card'] ?? null)?->card_number,
        ];
    }
}
