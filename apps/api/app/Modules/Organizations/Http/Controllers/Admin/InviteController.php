<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Admin;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationInvite;
use App\Modules\Organizations\Services\OrganizationAccess;
use App\Modules\Organizations\Services\OrganizationInvites;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Single-use registration links for an organization. The link is returned once, by `store`;
 * afterwards only its state is visible, so a lost link is revoked and replaced, never re-shown.
 */
final class InviteController
{
    public function __construct(private readonly OrganizationAccess $access, private readonly OrganizationInvites $invites) {}

    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize($request, $organization, Ability::OrganizationsView);
        // Card links (one per card of every batch) are managed with their batches, not listed here.
        $invites = OrganizationInvite::query()->where('organization_id', $organization->id)->whereNull('membership_card_id')
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(50);
        $accepted = User::query()->whereIn('id', $invites->getCollection()->pluck('accepted_user_id')->filter())
            ->get(['id', 'public_id', 'email'])->keyBy('id');

        return response()->json([
            'data' => $invites->getCollection()->map(static fn (OrganizationInvite $i): array => self::view($i, $accepted->get($i->accepted_user_id))),
            'meta' => ['total' => $invites->total()],
        ]);
    }

    public function store(Request $request, Organization $organization, AuditLogger $audit): JsonResponse
    {
        $actor = $this->authorize($request, $organization, Ability::OrganizationsManage);
        $data = $request->validate([
            'email' => ['nullable', 'string', 'email:rfc', 'max:254'],
            'name' => ['nullable', 'string', 'max:120'],
            'expires_in_days' => ['sometimes', 'integer', 'between:1,90'],
            'send_email' => ['sometimes', 'boolean'],
        ]);
        if (! $organization->isActive()) {
            throw ProblemException::conflict('organization_inactive', 'Only an active organization can invite members.');
        }
        $send = (bool) ($data['send_email'] ?? false);
        if ($send && empty($data['email'])) {
            throw ProblemException::conflict('invite_email_required', 'Add an email address to send the invite by email.');
        }

        $issued = DB::transaction(function () use ($organization, $actor, $data, $send, $audit): array {
            $issued = $this->invites->create(
                $organization, $actor, $data['email'] ?? null, $data['name'] ?? null, (int) ($data['expires_in_days'] ?? 14), $send,
            );
            $audit->record('organization.invite_created', $issued['invite'], null, [
                'organization' => $organization->public_id, 'personal' => $issued['invite']->email !== null,
                'emailed' => $issued['invite']->emailed_at !== null, 'expires_at' => $issued['invite']->expires_at?->toIso8601ZuluString(),
            ], $actor);

            return $issued;
        });

        // The only time the link is ever returned.
        return response()->json(['data' => [...self::view($issued['invite'], null), 'link' => $issued['link']]], 201);
    }

    public function revoke(Request $request, Organization $organization, string $invite, AuditLogger $audit): JsonResponse
    {
        $actor = $this->authorize($request, $organization, Ability::OrganizationsManage);
        $model = OrganizationInvite::query()->where('organization_id', $organization->id)->whereNull('membership_card_id')
            ->where('public_id', $invite)->firstOrFail();
        if (! $model->isUsable()) {
            throw ProblemException::conflict('invite_not_pending', 'Only a pending invite can be revoked.');
        }

        DB::transaction(function () use ($model, $actor, $audit): void {
            $this->invites->revoke($model, $actor);
            $audit->record('organization.invite_revoked', $model, ['state' => 'pending'], ['state' => 'revoked'], $actor);
        });

        return response()->json(['data' => self::view($model->fresh(), null)]);
    }

    private function authorize(Request $request, Organization $organization, Ability $ability): User
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, $ability);

        return $actor;
    }

    /** @return array<string, mixed> */
    private static function view(OrganizationInvite $invite, ?User $accepted): array
    {
        return [
            'id' => $invite->public_id,
            'state' => $invite->state(),
            'email' => $invite->email,
            'name' => $invite->name,
            'expires_at' => $invite->expires_at?->toIso8601ZuluString(),
            'emailed_at' => $invite->emailed_at?->toIso8601ZuluString(),
            'accepted_at' => $invite->accepted_at?->toIso8601ZuluString(),
            'accepted_by' => $accepted ? ['id' => $accepted->public_id, 'email' => $accepted->email] : null,
            'revoked_at' => $invite->revoked_at?->toIso8601ZuluString(),
            'created_at' => $invite->created_at->toIso8601ZuluString(),
        ];
    }
}
