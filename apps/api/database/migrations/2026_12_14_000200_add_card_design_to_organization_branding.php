<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The organization's membership card design (front and back artwork), shown on its website. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_branding', function (Blueprint $table): void {
            $table->foreignId('card_front_media_id')->nullable()->after('favicon_media_id')->constrained('organization_media')->nullOnDelete();
            $table->foreignId('card_back_media_id')->nullable()->after('card_front_media_id')->constrained('organization_media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('organization_branding', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('card_back_media_id');
            $table->dropConstrainedForeignId('card_front_media_id');
        });
    }
};
