<?php

declare(strict_types=1);

namespace App\Modules\Partners\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Partners\Models\Partner;
use Illuminate\Support\Facades\DB;

/**
 * Partial update of a partner's profile. Only fields present in `$data` change;
 * the audit entry records just the ones whose value actually differs.
 */
final class UpdatePartner
{
    private const PROFILE_FIELDS = ['slug', 'business_name', 'legal_name', 'description', 'website_url', 'is_featured'];

    public function __construct(private readonly AuditLogger $audit) {}

    /** @param  array<string, mixed>  $data */
    public function __invoke(Partner $partner, array $data): Partner
    {
        return DB::transaction(function () use ($partner, $data): Partner {
            $partner->fill(array_intersect_key($data, array_flip(self::PROFILE_FIELDS)));

            $old = [];
            $new = [];
            foreach ($partner->getDirty() as $field => $value) {
                $old[$field] = $partner->getOriginal($field);
                $new[$field] = $value;
            }
            $partner->save();

            if (array_key_exists('category_ids', $data)) {
                /** @var list<string> $categoryIds */
                $categoryIds = $data['category_ids'];
                $before = $partner->categories()->pluck('public_id')->sort()->values()->all();
                CreatePartner::syncCategories($partner, $categoryIds);
                if ($before !== collect($categoryIds)->sort()->values()->all()) {
                    $old['category_ids'] = $before;
                    $new['category_ids'] = $categoryIds;
                }
            }

            if ($new !== []) {
                $this->audit->record('partner.updated', $partner, $old, $new);
            }

            return $partner->refresh();
        });
    }
}
