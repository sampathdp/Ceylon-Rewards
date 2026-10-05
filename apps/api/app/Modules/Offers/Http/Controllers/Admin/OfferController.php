<?php

declare(strict_types=1);

namespace App\Modules\Offers\Http\Controllers\Admin;

use App\Modules\Offers\Actions\ChangeOfferStatus;
use App\Modules\Offers\Actions\CreateOffer;
use App\Modules\Offers\Actions\DeleteOffer;
use App\Modules\Offers\Actions\UpdateOffer;
use App\Modules\Offers\Http\Requests\ChangeOfferStatusRequest;
use App\Modules\Offers\Http\Requests\ListOffersRequest;
use App\Modules\Offers\Http\Requests\StoreOfferRequest;
use App\Modules\Offers\Http\Requests\UpdateOfferRequest;
use App\Modules\Offers\Http\Resources\OfferAdminResource;
use App\Modules\Offers\Models\PartnerOffer;
use App\Shared\Database\Search;
use App\Shared\Enums\LifecycleStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class OfferController
{
    /** The partner summary every offer response shows, selected in one eager-load query. */
    private const PARTNER = 'partner:id,public_id,slug,business_name';

    public function index(ListOffersRequest $request): AnonymousResourceCollection
    {
        $query = PartnerOffer::query()->with(self::PARTNER);

        if (($partner = $request->partner()) !== null) {
            // Resolve the public id to the indexed foreign key with a subquery, so unknown ids simply match nothing.
            $query->whereIn('partner_id', static fn ($q) => $q->select('id')->from('partners')->where('public_id', $partner));
        }
        if (($status = $request->status()) !== null) {
            $query->where('status', $status->value);
        }
        if (($featured = $request->featured()) !== null) {
            $query->where('is_featured', $featured);
        }
        if (($term = $request->search()) !== null) {
            Search::prefix($query, ['title'], $term);
        }

        foreach ($request->sorts() as [$column, $direction]) {
            $query->orderBy($column, $direction);
        }
        $query->orderByDesc('id');

        return OfferAdminResource::collection($query->paginate($request->perPage())->withQueryString());
    }

    public function show(PartnerOffer $offer): OfferAdminResource
    {
        Gate::authorize('view', $offer);

        return new OfferAdminResource($offer->load(self::PARTNER));
    }

    public function store(StoreOfferRequest $request, CreateOffer $create): JsonResponse
    {
        /** @var array{partner_id: string, title: string} $data */
        $data = $request->validated();

        $offer = $create($data)->load(self::PARTNER);

        return (new OfferAdminResource($offer))->response()->setStatusCode(201)
            ->header('Location', route('admin.offers.show', $offer));
    }

    public function update(UpdateOfferRequest $request, PartnerOffer $offer, UpdateOffer $update): OfferAdminResource
    {
        return new OfferAdminResource($update($offer, $request->validated())->load(self::PARTNER));
    }

    public function updateStatus(ChangeOfferStatusRequest $request, PartnerOffer $offer, ChangeOfferStatus $change): OfferAdminResource
    {
        $reason = $request->validated('reason');

        return new OfferAdminResource(
            $change($offer, LifecycleStatus::from($request->validated('status')), is_string($reason) ? $reason : null)
                ->load(self::PARTNER),
        );
    }

    public function destroy(PartnerOffer $offer, DeleteOffer $delete): JsonResponse
    {
        Gate::authorize('delete', $offer);

        $delete($offer);

        return response()->json(null, 204);
    }
}
