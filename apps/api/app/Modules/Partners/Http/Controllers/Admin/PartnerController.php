<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin;

use App\Modules\Partners\Actions\CreatePartner;
use App\Modules\Partners\Actions\DeletePartner;
use App\Modules\Partners\Actions\UpdatePartner;
use App\Modules\Partners\Http\Requests\ListPartnersRequest;
use App\Modules\Partners\Http\Requests\StorePartnerRequest;
use App\Modules\Partners\Http\Requests\UpdatePartnerRequest;
use App\Modules\Partners\Http\Resources\PartnerAdminResource;
use App\Modules\Partners\Models\Partner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

final class PartnerController
{
    public function index(ListPartnersRequest $request): AnonymousResourceCollection
    {
        $query = Partner::query()->with('categories')->withCount(['locations', 'offers']);

        if (($status = $request->status()) !== null) {
            $query->where('status', $status->value);
        }
        if (($featured = $request->featured()) !== null) {
            $query->where('is_featured', $featured);
        }
        if (($source = $request->source()) !== null) {
            $query->where('source', $source);
        }
        if (($category = $request->category()) !== null) {
            $query->whereHas('categories', static fn ($q) => $q->where('partner_categories.slug', $category));
        }
        if (($term = $request->search()) !== null) {
            $query->search($term);
        }

        foreach ($request->sorts() as [$column, $direction]) {
            $query->orderBy($column, $direction);
        }

        // `id` is the tiebreaker, so pages never repeat or skip rows when values tie.
        $query->orderBy('business_name')->orderBy('id');

        return PartnerAdminResource::collection($query->paginate($request->perPage())->withQueryString());
    }

    public function show(Partner $partner): PartnerAdminResource
    {
        Gate::authorize('view', $partner);

        return new PartnerAdminResource($partner->load(['categories', 'owners'])->loadCount(['locations', 'offers']));
    }

    public function store(StorePartnerRequest $request, CreatePartner $create): JsonResponse
    {
        /** @var array{business_name: string, category_ids?: list<string>} $data */
        $data = $request->validated();

        $partner = $create($data)->load('categories')->loadCount(['locations', 'offers']);

        return (new PartnerAdminResource($partner))->response()->setStatusCode(201)
            ->header('Location', route('admin.partners.show', $partner));
    }

    public function update(UpdatePartnerRequest $request, Partner $partner, UpdatePartner $update): PartnerAdminResource
    {
        $partner = $update($partner, $request->validated())->load('categories')->loadCount(['locations', 'offers']);

        return new PartnerAdminResource($partner);
    }

    public function destroy(Partner $partner, DeletePartner $delete): JsonResponse
    {
        Gate::authorize('delete', $partner);

        $delete($partner);

        return response()->json(null, 204);
    }
}
