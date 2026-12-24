<?php

declare(strict_types=1);

namespace App\Modules\Geography\Http\Controllers;

use App\Modules\Geography\Models\District;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Http\Controllers\Public\PartnerController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Districts that currently have at least one active outlet of an active partner (for the directory
 * filter). `?all=1` lists every district, for address forms.
 */
final class DistrictController
{
    public function index(Request $request): JsonResponse
    {
        $districts = District::query()
            ->when(! $request->boolean('all'), static fn ($all) => $all->whereExists(static fn ($q) => $q->selectRaw('1')->from('partner_locations')
                ->whereColumn('partner_locations.district_id', 'districts.id')
                ->where('partner_locations.status', 'active')
                ->whereNull('partner_locations.deleted_at')
                ->whereExists(static fn ($p) => $p->selectRaw('1')->from('partners')
                    ->whereColumn('partners.id', 'partner_locations.partner_id')
                    ->where('partners.status', PartnerStatus::Active->value)
                    ->whereNull('partners.deleted_at'))))
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return response()->json(['data' => $districts->map(static fn (District $d): array => [
            'slug' => $d->slug,
            'name' => $d->name,
        ])->all()])->header('Cache-Control', PartnerController::CACHE_CONTROL);
    }
}
