<?php

declare(strict_types=1);

namespace App\Modules\Partners\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerContact;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Facades\DB;

/**
 * A signed-in user submits their own business. It is created as a DRAFT (never public), flagged
 * `source = self`, linked to the user as owner, and waits for an admin to activate it.
 * One business per user. Partner, owner link, contact and audit entry are one transaction.
 */
final class SubmitBusinessProfile
{
    public function __construct(private readonly CreatePartner $create, private readonly AuditLogger $audit) {}

    /**
     * @param  array{business_name: string, legal_name?: string|null, description?: string|null, website_url?: string|null, category_ids?: list<string>, contact_phone?: string|null, contact_email?: string|null}  $data
     */
    public function __invoke(User $owner, array $data): Partner
    {
        if ($owner->ownedPartners()->exists()) {
            throw new ProblemException(409, 'business_exists', 'Business already submitted', 'You already have a business profile. Edit it instead.');
        }

        return DB::transaction(function () use ($owner, $data): Partner {
            $partner = ($this->create)([
                'business_name' => $data['business_name'],
                'legal_name' => $data['legal_name'] ?? null,
                'description' => $data['description'] ?? null,
                'website_url' => $data['website_url'] ?? null,
                'category_ids' => $data['category_ids'] ?? [],
            ]);

            // Never public until an admin approves: status stays `draft`, source marks it for review.
            $partner->forceFill(['source' => 'self', 'submitted_at' => now()])->save();
            $partner->owners()->attach($owner->id);

            self::saveContact($partner, $owner, $data);

            $this->audit->record('partner.submitted', $partner, null, ['business_name' => $partner->business_name, 'source' => 'self'], $owner);

            return $partner->refresh();
        });
    }

    /** @param  array<string, mixed>  $data */
    public static function saveContact(Partner $partner, User $owner, array $data): void
    {
        if (! array_key_exists('contact_phone', $data) && ! array_key_exists('contact_email', $data)) {
            return;
        }

        $contact = $partner->contacts()->where('is_primary', true)->first() ?? new PartnerContact(['partner_id' => $partner->id, 'is_primary' => true]);
        $contact->fill([
            'name' => $owner->customerProfile?->fullName() ?: $partner->business_name,
            'phone' => $data['contact_phone'] ?? $contact->phone,
            'email' => $data['contact_email'] ?? $contact->email,
        ])->save();
    }
}
