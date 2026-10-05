<?php

declare(strict_types=1);

namespace App\Modules\Partners\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates a partner as a draft (it appears on the website only once activated).
 * The partner, its category links and the audit entry are one transaction.
 */
final class CreatePartner
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{business_name: string, slug?: string|null, legal_name?: string|null, description?: string|null, website_url?: string|null, is_featured?: bool, category_ids?: list<string>}  $data
     */
    public function __invoke(array $data): Partner
    {
        return DB::transaction(function () use ($data): Partner {
            $partner = new Partner([
                'slug' => $data['slug'] ?? $this->uniqueSlug($data['business_name']),
                'business_name' => $data['business_name'],
                'legal_name' => $data['legal_name'] ?? null,
                'description' => $data['description'] ?? null,
                'website_url' => $data['website_url'] ?? null,
                'is_featured' => $data['is_featured'] ?? false,
            ]);
            $partner->save();

            $this->syncCategories($partner, $data['category_ids'] ?? []);

            $this->audit->record('partner.created', $partner, null, [
                'business_name' => $partner->business_name,
                'slug' => $partner->slug,
                'is_featured' => $partner->is_featured,
            ]);

            return $partner->refresh();
        });
    }

    /**
     * The first id is the primary category. Public ids map to internal ids in one query.
     *
     * @param  list<string>  $publicIds
     */
    public static function syncCategories(Partner $partner, array $publicIds): void
    {
        $ids = PartnerCategory::query()->whereIn('public_id', $publicIds)->pluck('id', 'public_id');

        $sync = [];
        foreach ($publicIds as $i => $publicId) {
            $sync[$ids[$publicId]] = ['is_primary' => $i === 0];
        }

        $partner->categories()->sync($sync);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'partner', 100, '');
        $slug = $base;

        // Soft-deleted partners keep their slug reserved, so look at them too.
        for ($n = 2; Partner::withTrashed()->where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
}
