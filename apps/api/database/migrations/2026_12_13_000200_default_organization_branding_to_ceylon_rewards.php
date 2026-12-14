<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Organization websites start with the look of the Ceylon Rewards website: near-black surfaces, gold
 * accents, Cinzel headings and Manrope body text. Existing websites whose branding was never changed
 * from the previous (navy and white) defaults are moved to the new defaults; customised ones are kept.
 */
return new class extends Migration
{
    private const OLD = [
        'color_primary' => '#14263D', 'color_secondary' => '#F2D59B', 'color_accent' => '#C8A24A',
        'color_background' => '#FFFFFF', 'color_surface' => '#F6F4EF', 'color_text' => '#14181F',
        'color_text_muted' => '#5B6270', 'color_button' => '#14263D', 'color_link' => '#1D4E89',
        'heading_font' => 'playfair-display', 'body_font' => 'inter', 'heading_weight' => 700,
        'header_style' => 'solid', 'footer_style' => 'columns', 'button_style' => 'solid',
        'border_radius' => 10, 'card_style' => 'bordered',
    ];

    private const NEW = [
        'color_primary' => '#0B0C10', 'color_secondary' => '#DFB74A', 'color_accent' => '#DFB74A',
        'color_background' => '#050505', 'color_surface' => '#0B0C10', 'color_text' => '#F5F5F7',
        'color_text_muted' => '#8B8E96', 'color_button' => '#DFB74A', 'color_link' => '#F5DC8E',
        'heading_font' => 'cinzel', 'body_font' => 'manrope', 'heading_weight' => 600,
        'header_style' => 'transparent', 'footer_style' => 'columns', 'button_style' => 'pill',
        'border_radius' => 16, 'card_style' => 'bordered',
    ];

    public function up(): void
    {
        $this->setDefaults(self::NEW);

        // The "New organization" dialog always sent gold (#DFB74A) as the secondary colour, so a
        // website created there and never restyled carries that value instead of the column default.
        $untouched = DB::table('organization_branding')
            ->whereNull('nav_font')
            ->where('base_font_size', 16)
            ->where('heading_scale', 1.25)
            ->where('body_weight', 400)
            ->where('container_width', 'standard')
            ->where('nav_layout', 'left');
        foreach (self::OLD as $column => $value) {
            if ($column === 'color_secondary') {
                $untouched->whereIn(DB::raw('UPPER(color_secondary)'), ['#F2D59B', '#DFB74A']);
            } elseif (str_starts_with($column, 'color_')) {
                $untouched->where(DB::raw("UPPER({$column})"), $value);
            } else {
                $untouched->where($column, $value);
            }
        }
        $untouched->update([...self::NEW, 'updated_at' => now()]);
    }

    public function down(): void
    {
        $this->setDefaults(self::OLD);
    }

    /** @param  array<string, string|int>  $defaults */
    private function setDefaults(array $defaults): void
    {
        Schema::table('organization_branding', function (Blueprint $table) use ($defaults): void {
            foreach ($defaults as $column => $value) {
                match (true) {
                    str_starts_with($column, 'color_') => $table->char($column, 7)->default($value)->change(),
                    $column === 'heading_weight' => $table->unsignedSmallInteger($column)->default($value)->change(),
                    $column === 'border_radius' => $table->unsignedTinyInteger($column)->default($value)->change(),
                    default => $table->string($column, $column === 'heading_font' || $column === 'body_font' ? 40 : 20)->default($value)->change(),
                };
            }
        });
    }
};
