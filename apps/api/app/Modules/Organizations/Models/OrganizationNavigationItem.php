<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property bool $is_visible
 * @property bool $open_in_new_tab
 */
class OrganizationNavigationItem extends Model
{
    use HasPublicId;

    protected $table = 'organization_navigation_items';

    /** @var list<string> */
    protected $fillable = ['placement', 'label', 'organization_page_id', 'url', 'open_in_new_tab', 'is_visible', 'sort_order'];

    protected function casts(): array
    {
        return ['open_in_new_tab' => 'boolean', 'is_visible' => 'boolean', 'sort_order' => 'integer'];
    }

    /** @return BelongsTo<OrganizationPage, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(OrganizationPage::class, 'organization_page_id');
    }
}
