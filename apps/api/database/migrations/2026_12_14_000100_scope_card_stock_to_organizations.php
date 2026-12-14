<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Card stock belongs to an organization. A batch is manufactured for one organization, its cards carry
 * that organization's card prefix (CR-0001 for the platform, ACME-0001 for "acme"), and a member is only
 * ever given a card from their own organization's stock.
 *
 * Backward compatible: every existing batch belongs to the platform organization, whose prefix stays `CR`,
 * so existing card numbers and batch codes keep their meaning.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_membership_settings', function (Blueprint $table): void {
            $table->string('card_prefix', 6)->nullable()->after('number_prefix')
                ->comment('Printed in front of physical card numbers and batch codes (CR-0001, CR-BATCH-2026-001). Fixed once set.');
        });

        $platform = DB::table('organizations')->where('is_platform', true)->value('id');
        $settings = DB::table('organization_membership_settings as s')->join('organizations as o', 'o.id', '=', 's.organization_id')
            ->orderByDesc('o.is_platform')->orderBy('s.id')->get(['s.id', 'o.slug', 'o.is_platform']);
        foreach ($settings as $row) {
            DB::table('organization_membership_settings')->where('id', $row->id)
                ->update(['card_prefix' => $row->is_platform ? 'CR' : $this->freeCardPrefix((string) $row->slug)]);
        }

        Schema::table('organization_membership_settings', function (Blueprint $table): void {
            $table->string('card_prefix', 6)->nullable(false)->change();
            $table->unique('card_prefix', 'uq_organization_membership_settings_card_prefix');
        });

        Schema::table('card_batches', function (Blueprint $table): void {
            $table->foreignId('organization_id')->nullable()->after('public_id')->constrained('organizations')->restrictOnDelete();
        });
        if ($platform !== null) {
            DB::table('card_batches')->whereNull('organization_id')->update(['organization_id' => $platform]);
        }
        Schema::table('card_batches', function (Blueprint $table): void {
            $table->unsignedBigInteger('organization_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('card_batches', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('organization_id');
        });
        Schema::table('organization_membership_settings', function (Blueprint $table): void {
            $table->dropUnique('uq_organization_membership_settings_card_prefix');
            $table->dropColumn('card_prefix');
        });
    }

    /** Same rule as Slugs::cardPrefix (kept here so the migration does not depend on application code). */
    private function freeCardPrefix(string $slug): string
    {
        $code = strtoupper(substr((string) preg_replace('/[^a-z0-9]/', '', $slug), 0, 6)) ?: 'ORG';
        $prefix = $code;
        for ($n = 2; $prefix === 'CR' || DB::table('organization_membership_settings')->where('card_prefix', $prefix)->exists(); $n++) {
            $prefix = substr($code, 0, 4).$n;
        }

        return $prefix;
    }
};
