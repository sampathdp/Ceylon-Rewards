<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Controllers\Admin;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Http\Controllers\Admin\InviteController;
use App\Modules\Organizations\Services\OrganizationInvites;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * A registration link made from one stock card: whoever registers with it gets this card when their
 * membership gets a card. Until then the card is held back from the stock given to other members.
 */
final class CardInviteController
{
    public function store(Request $request, MembershipCard $card, OrganizationInvites $invites, AuditLogger $audit): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validate([
            'email' => ['nullable', 'string', 'email:rfc', 'max:254'],
            'name' => ['nullable', 'string', 'max:120'],
            'expires_in_days' => ['sometimes', 'integer', 'between:1,90'],
            'send_email' => ['sometimes', 'boolean'],
        ]);
        $organization = OrganizationInvites::cardOrganization($card);
        if ($organization === null) {
            throw ProblemException::conflict('card_not_assignable', 'Only an unassigned stock card can get a registration link.');
        }
        if (! $organization->isActive()) {
            throw ProblemException::conflict('organization_inactive', 'Only an active organization can invite members.');
        }
        $send = (bool) ($data['send_email'] ?? false);
        if ($send && empty($data['email'])) {
            throw ProblemException::conflict('invite_email_required', 'Add an email address to send the invite by email.');
        }

        $issued = DB::transaction(function () use ($invites, $organization, $actor, $data, $send, $card, $audit): array {
            $issued = $invites->create(
                $organization, $actor, $data['email'] ?? null, $data['name'] ?? null, (int) ($data['expires_in_days'] ?? 14), $send, $card,
            );
            $audit->record('organization.invite_created', $issued['invite'], null, [
                'organization' => $organization->public_id, 'card' => $card->card_number, 'personal' => $issued['invite']->email !== null,
                'emailed' => $issued['invite']->emailed_at !== null, 'expires_at' => $issued['invite']->expires_at->toIso8601ZuluString(),
            ], $actor);

            return $issued;
        });

        // The only time the link is ever returned.
        return response()->json(['data' => [
            ...InviteController::view($issued['invite']->setRelation('card', $card), null),
            'organization' => ['id' => $organization->public_id, 'name' => $organization->name],
            'link' => $issued['link'],
        ]], 201);
    }
}
