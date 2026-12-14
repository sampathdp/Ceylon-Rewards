<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Design tokens of an organization website. Every value comes from an allow-list or a validated
 * HEX colour; no free CSS or font URL is ever stored.
 *
 * @property string $color_primary
 * @property string $color_secondary
 * @property string $color_accent
 * @property string $color_background
 * @property string $color_surface
 * @property string $color_text
 * @property string $color_text_muted
 * @property string $color_button
 * @property string $color_link
 */
class OrganizationBranding extends Model
{
    public const COLORS = ['primary', 'secondary', 'accent', 'background', 'surface', 'text', 'text_muted', 'button', 'link'];

    /** Image slots: logos, favicon and the membership card design (front and back artwork). */
    public const ASSETS = ['logo', 'logo_alt', 'logo_dark', 'favicon', 'card_front', 'card_back'];

    /** Asset slot => relation name. */
    public const ASSET_RELATIONS = [
        'logo' => 'logo', 'logo_alt' => 'logoAlt', 'logo_dark' => 'logoDark', 'favicon' => 'favicon',
        'card_front' => 'cardFront', 'card_back' => 'cardBack',
    ];

    public const OPTIONS = [
        'header_style' => ['solid', 'transparent', 'minimal'],
        'footer_style' => ['simple', 'columns', 'dark'],
        'button_style' => ['solid', 'outline', 'pill'],
        'card_style' => ['flat', 'bordered', 'shadow'],
        'container_width' => ['narrow', 'standard', 'wide'],
        'nav_layout' => ['left', 'center', 'split'],
    ];

    protected $table = 'organization_branding';

    /** @var list<string> */
    protected $fillable = [
        'logo_media_id', 'logo_alt_media_id', 'logo_dark_media_id', 'favicon_media_id', 'card_front_media_id', 'card_back_media_id',
        'color_primary', 'color_secondary', 'color_accent', 'color_background', 'color_surface',
        'color_text', 'color_text_muted', 'color_button', 'color_link',
        'heading_font', 'body_font', 'nav_font', 'base_font_size', 'heading_scale', 'heading_weight', 'body_weight',
        'header_style', 'footer_style', 'button_style', 'border_radius', 'card_style', 'container_width', 'nav_layout',
    ];

    protected function casts(): array
    {
        return [
            'base_font_size' => 'integer', 'heading_scale' => 'float', 'heading_weight' => 'integer',
            'body_weight' => 'integer', 'border_radius' => 'integer',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<OrganizationMedia, $this> */
    public function logo(): BelongsTo
    {
        return $this->belongsTo(OrganizationMedia::class, 'logo_media_id');
    }

    /** @return BelongsTo<OrganizationMedia, $this> */
    public function logoAlt(): BelongsTo
    {
        return $this->belongsTo(OrganizationMedia::class, 'logo_alt_media_id');
    }

    /** @return BelongsTo<OrganizationMedia, $this> */
    public function logoDark(): BelongsTo
    {
        return $this->belongsTo(OrganizationMedia::class, 'logo_dark_media_id');
    }

    /** @return BelongsTo<OrganizationMedia, $this> */
    public function favicon(): BelongsTo
    {
        return $this->belongsTo(OrganizationMedia::class, 'favicon_media_id');
    }

    /** @return BelongsTo<OrganizationMedia, $this> */
    public function cardFront(): BelongsTo
    {
        return $this->belongsTo(OrganizationMedia::class, 'card_front_media_id');
    }

    /** @return BelongsTo<OrganizationMedia, $this> */
    public function cardBack(): BelongsTo
    {
        return $this->belongsTo(OrganizationMedia::class, 'card_back_media_id');
    }
}
