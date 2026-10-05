<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Controllers\Admin;

use App\Modules\Cards\Actions\IssuePhysicalCard;
use App\Modules\Cards\Actions\ReplacePhysicalCard;
use App\Modules\Cards\Http\Requests\CardActionRequest;
use App\Modules\Cards\Http\Requests\ListCardsRequest;
use App\Modules\Cards\Http\Resources\CardAdminResource;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Support\VerificationUrls;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use App\Shared\Database\Search;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class CardController
{
    private const WITH = ['membership:id,public_id,membership_number', 'replacedBy:id,public_id'];

    public function index(ListCardsRequest $request): AnonymousResourceCollection
    {
        $query = MembershipCard::query()->with(self::WITH);

        if (($status = $request->status()) !== null) {
            $query->where('status', $status->value);
        }
        if (($kind = $request->kind()) !== null) {
            $query->where('kind', $kind->value);
        }
        if (($term = $request->search()) !== null) {
            Search::prefix($query, ['card_number'], $term); // unique index: a prefix match is a range scan
        }

        return CardAdminResource::collection($query->orderByDesc('id')->paginate($request->perPage())->withQueryString());
    }

    public function show(MembershipCard $card): CardAdminResource
    {
        Gate::authorize('view', $card);

        return new CardAdminResource($card->load(self::WITH));
    }

    /** Issues the physical card of a membership. The verification address is returned once and never stored. */
    public function issue(CardActionRequest $request, Membership $membership, IssuePhysicalCard $issue): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return $this->issued($issue($actor, $membership));
    }

    public function replace(CardActionRequest $request, MembershipCard $card, ReplacePhysicalCard $replace): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return $this->issued($replace($actor, $card, $request->reason()));
    }

    /** @param  array{card: MembershipCard, token: string}  $issued */
    private function issued(array $issued): JsonResponse
    {
        $card = $issued['card']->load(self::WITH);

        return (new CardAdminResource($card))->additional(['verification' => [
            'qr_url' => VerificationUrls::qr($issued['token']),
            'nfc_url' => VerificationUrls::nfc($issued['token']),
            'note' => 'Shown once. The secret is stored only as a hash and cannot be displayed again.',
        ]])->response()->setStatusCode(201);
    }
}
