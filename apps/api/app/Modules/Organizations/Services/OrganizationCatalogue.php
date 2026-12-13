<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Partners\Http\Controllers\Public\PartnerController;
use App\Modules\Partners\Models\Partner;
use Illuminate\Database\Eloquent\Builder;

/**
 * Partners and offers visible for one organization: the global "active" rules plus the organization's
 * assignments. Partner records are shared between organizations, never copied. The platform
 * organization keeps the full network, as the general programme always did.
 */
final class OrganizationCatalogue
{
    /** @return Builder<Partner> */
    public function partners(Organization $organization): Builder
    {
        $query = PartnerController::publicQuery();
        if (! $organization->is_platform) {
            $query->whereIn('id', static fn ($q) => $q->select('partner_id')->from('organization_partner_assignments')
                ->where('organization_id', $organization->id));
        }

        return $query;
    }

    /** @return Builder<PartnerOffer> */
    public function offers(Organization $organization): Builder
    {
        $query = PartnerOffer::query()->active()->whereHas('partner', static fn ($q) => $q->active())
            ->with([
                'partner:id,public_id,slug,business_name,cover_media_file_id',
                'partner.cover' => static fn ($q) => $q->select('id', 'public_id', 'disk', 'path', 'width', 'height', 'alt_text', 'visibility'),
                'partner.categories' => static fn ($q) => $q->where('partner_categories.is_active', true),
                'discount' => static fn ($q) => $q->active(),
            ]);
        if (! $organization->is_platform) {
            // Both the offer and its partner must be assigned to the organization.
            $query->whereIn('id', static fn ($q) => $q->select('partner_offer_id')->from('organization_offer_assignments')
                ->where('organization_id', $organization->id))
                ->whereIn('partner_id', static fn ($q) => $q->select('partner_id')->from('organization_partner_assignments')
                    ->where('organization_id', $organization->id));
        }

        return $query;
    }
}
