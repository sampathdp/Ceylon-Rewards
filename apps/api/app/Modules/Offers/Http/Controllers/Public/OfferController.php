<?php

declare(strict_types=1);

namespace App\Modules\Offers\Http\Controllers\Public;

use App\Modules\Offers\Http\Requests\ListPublicOffersRequest;
use App\Modules\Offers\Http\Resources\OfferPublicResource;
use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Partners\Http\Controllers\Public\PartnerController;
use Illuminate\Http\JsonResponse;

/**
 * Offers running right now: status active AND inside the date window (never status
 * alone) AND the partner itself active and not deleted.
 */
final class OfferController
{
    public function index(ListPublicOffersRequest $request): JsonResponse
    {
        $query = PartnerOffer::query()->active()
            ->whereHas('partner', static fn ($q) => $q->active())
            ->with([
                'partner:id,public_id,slug,business_name,cover_media_file_id',
                'partner.cover' => static fn ($q) => $q->select('id', 'public_id', 'disk', 'path', 'width', 'height', 'alt_text', 'visibility'),
                'partner.categories' => static fn ($q) => $q->where('partner_categories.is_active', true),
                'discount' => static fn ($q) => $q->active(),
            ]);

        if (($featured = $request->featured()) !== null) {
            $query->where('is_featured', $featured);
        }
        if (($partner = $request->partner()) !== null) {
            $query->whereIn('partner_id', static fn ($q) => $q->select('id')->from('partners')->where('slug', $partner));
        }

        $page = $query->orderByDesc('is_featured')->orderBy('display_order')->orderByDesc('starts_at')->orderBy('id')
            ->paginate($request->perPage())->withQueryString();

        return OfferPublicResource::collection($page)->response()->header('Cache-Control', PartnerController::CACHE_CONTROL);
    }
}
