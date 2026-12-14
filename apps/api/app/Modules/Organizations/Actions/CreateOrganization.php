<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMembershipSettings;
use App\Modules\Organizations\Services\WebsiteProvisioner;
use App\Modules\Organizations\Support\Slugs;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates an organization and provisions everything it operates with, in one transaction: membership
 * settings (registration closed), a draft website, branding, default pages and navigation. The website
 * is never published here; an administrator publishes it explicitly.
 */
final class CreateOrganization
{
    public function __construct(private readonly WebsiteProvisioner $provisioner, private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $details  validated organization fields (+ optional slug, status)
     * @param  array<string, mixed>  $website  validated website fields (+ optional enabled)
     * @param  array<string, mixed>  $branding  validated branding fields
     */
    public function __invoke(User $actor, array $details, array $website = [], array $branding = []): Organization
    {
        $slug = $details['slug'] ?? null;
        $status = $details['status'] ?? 'active';
        unset($details['slug'], $details['status']);

        try {
            return DB::transaction(function () use ($actor, $details, $website, $branding, $slug, $status): Organization {
                $organization = new Organization($details);
                $organization->forceFill([
                    'slug' => $slug ?? Slugs::generate((string) $details['name']),
                    'status' => $status, 'is_platform' => false, 'created_by_user_id' => $actor->id,
                ])->save();

                $settings = new OrganizationMembershipSettings([
                    'registration_enabled' => false, 'number_prefix' => Slugs::numberPrefix($organization->slug),
                    'number_padding' => 4, 'validity_months' => 12, 'approval_sla_working_hours' => 48,
                    'eligibility_fields' => [],
                ]);
                $settings->forceFill(['card_prefix' => Slugs::cardPrefix($organization->slug)]);
                $settings->organization()->associate($organization);
                $settings->save();

                $created = $this->provisioner->ensure($organization);

                $enabled = $website['enabled'] ?? true;
                unset($website['enabled']);
                $site = $organization->website()->firstOrFail();
                $site->fill(array_filter($website, static fn ($v): bool => $v !== null));
                if ($enabled === false) {
                    $site->forceFill(['status' => 'archived']);
                }
                $site->save();
                if ($branding !== []) {
                    $organization->branding()->firstOrFail()->fill($branding)->save();
                }

                $this->audit->record('organization.created', $organization, null, [
                    'slug' => $organization->slug, 'name' => $organization->name, 'status' => $status,
                ], $actor);
                $this->audit->record('organization_website.provisioned', $organization, null, [
                    'pages' => $created['pages'], 'navigation' => $created['navigation'], 'website_status' => $site->status,
                ], $actor);

                return $organization;
            });
        } catch (UniqueConstraintViolationException) {
            // Two concurrent creations with the same slug: the database decides, the loser is told plainly.
            throw ValidationException::withMessages(['slug' => 'This address is already taken. Choose another.']);
        }
    }
}
