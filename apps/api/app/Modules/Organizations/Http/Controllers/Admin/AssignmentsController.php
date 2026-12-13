<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Admin;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\OrganizationAccess;
use App\Modules\Organizations\Services\SiteCache;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Partners, offers and administrators assigned to an organization. Only central staff
 * (organizations.manage) change assignments; assigned administrators can see them.
 */
final class AssignmentsController
{
    /** Assignment role => ability the admin must already hold through a role. */
    private const ROLE_REQUIRES = [
        'corporate_admin' => Ability::OrganizationsView,
        'hr' => Ability::EligibilityVerify,
        'content_manager' => Ability::OrganizationPagesUpdate,
    ];

    public function __construct(private readonly OrganizationAccess $access) {}

    public function show(Request $request, Organization $organization): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationsView);

        return response()->json(['data' => $this->payload($organization)]);
    }

    public function update(Request $request, Organization $organization, AuditLogger $audit, SiteCache $cache): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationsManage);
        $data = $request->validate([
            'partner_ids' => ['present', 'array', 'max:2000'],
            'partner_ids.*' => ['string', 'size:26', 'distinct'],
            'offer_ids' => ['present', 'array', 'max:5000'],
            'offer_ids.*' => ['string', 'size:26', 'distinct'],
            'admins' => ['present', 'array', 'max:200'],
            'admins.*.user_id' => ['required', 'string', 'size:26', 'distinct'],
            'admins.*.role' => ['required', Rule::in(array_keys(self::ROLE_REQUIRES))],
        ]);
        $partners = DB::table('partners')->whereIn('public_id', $data['partner_ids'])->whereNull('deleted_at')->pluck('id')->all();
        $offers = DB::table('partner_offers')->whereIn('public_id', $data['offer_ids'])->pluck('id')->all();
        if (count($partners) !== count($data['partner_ids']) || count($offers) !== count($data['offer_ids'])) {
            throw ProblemException::conflict('assignment_unknown', 'A selected partner or offer no longer exists.');
        }
        if (DB::table('partner_offers')->whereIn('id', $offers)->whereNotIn('partner_id', $partners)->exists()) {
            throw ProblemException::conflict('offer_partner_missing', 'Assign each offer\'s partner to the organization first.');
        }
        $admins = User::query()->whereIn('public_id', array_column($data['admins'], 'user_id'))->get()->keyBy('public_id');
        foreach ($data['admins'] as $assignment) {
            $user = $admins[$assignment['user_id']] ?? null;
            if ($user === null || ! $user->isAdmin() || ! $user->hasAbility(self::ROLE_REQUIRES[$assignment['role']])) {
                throw ProblemException::conflict('assignment_role_missing', 'Give the administrator the matching admin role before assigning the organization.');
            }
        }

        DB::transaction(function () use ($organization, $partners, $offers, $admins, $data, $actor, $audit, $cache): void {
            $before = DB::table('organization_user_assignments')->where('organization_id', $organization->id)->count();
            foreach (['organization_partner_assignments', 'organization_offer_assignments', 'organization_user_assignments'] as $table) {
                DB::table($table)->where('organization_id', $organization->id)->delete();
            }
            $now = now();
            DB::table('organization_partner_assignments')->insert(array_map(static fn (int $id): array => [
                'organization_id' => $organization->id, 'partner_id' => $id, 'created_at' => $now, 'updated_at' => $now,
            ], $partners));
            DB::table('organization_offer_assignments')->insert(array_map(static fn (int $id): array => [
                'organization_id' => $organization->id, 'partner_offer_id' => $id, 'created_at' => $now, 'updated_at' => $now,
            ], $offers));
            DB::table('organization_user_assignments')->insert(array_map(static fn (array $a): array => [
                'organization_id' => $organization->id, 'admin_user_id' => $admins[$a['user_id']]->id,
                'role' => $a['role'], 'assigned_by_user_id' => $actor->id, 'created_at' => $now, 'updated_at' => $now,
            ], $data['admins']));
            $cache->bump($organization);
            $audit->record('organization.assignments_updated', $organization, ['admins' => $before], [
                'partners' => count($partners), 'offers' => count($offers), 'admins' => count($data['admins']),
            ], $actor);
        });

        return response()->json(['data' => $this->payload($organization)]);
    }

    /** @return array<string, mixed> */
    private function payload(Organization $organization): array
    {
        return [
            'partners' => DB::table('organization_partner_assignments as a')->join('partners', 'partners.id', '=', 'a.partner_id')
                ->where('a.organization_id', $organization->id)->orderBy('partners.business_name')
                ->get(['partners.public_id as id', 'partners.business_name as name', 'partners.status']),
            'offers' => DB::table('organization_offer_assignments as a')->join('partner_offers', 'partner_offers.id', '=', 'a.partner_offer_id')
                ->join('partners', 'partners.id', '=', 'partner_offers.partner_id')
                ->where('a.organization_id', $organization->id)->orderBy('partner_offers.title')
                ->get(['partner_offers.public_id as id', 'partner_offers.title', 'partners.public_id as partner_id', 'partners.business_name as partner_name']),
            'admins' => DB::table('organization_user_assignments as a')->join('users', 'users.id', '=', 'a.admin_user_id')
                ->leftJoin('admin_profiles', 'admin_profiles.user_id', '=', 'users.id')
                ->where('a.organization_id', $organization->id)->orderBy('users.email')
                ->get(['users.public_id as user_id', 'users.email', 'admin_profiles.display_name as name', 'a.role']),
        ];
    }
}
