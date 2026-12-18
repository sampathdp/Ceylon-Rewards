<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The live selfie taken at registration (or the face photo staff add) proves who holds the card and is
 * shown when a card is scanned. It is no longer the member's profile picture: that one is optional and
 * chosen by the member. Existing rows: a photo stored within 15 minutes of the account being created is
 * the registration selfie, so it moves to the new column; a photo added later was the member's choice
 * and stays the profile picture.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_profiles', function (Blueprint $table) {
            $table->foreignId('verification_photo_media_file_id')->nullable()->after('photo_media_file_id')
                ->constrained('media_files')->nullOnDelete()
                ->comment('Live selfie / face photo shown when the card is scanned; never the profile picture');
        });

        // Two plain statements: MySQL does not promise the order of assignments in a multi-table UPDATE.
        DB::table('customer_profiles')
            ->join('media_files', 'media_files.id', '=', 'customer_profiles.photo_media_file_id')
            ->whereRaw('media_files.created_at <= DATE_ADD(customer_profiles.created_at, INTERVAL 15 MINUTE)')
            ->update(['customer_profiles.verification_photo_media_file_id' => DB::raw('customer_profiles.photo_media_file_id')]);
        DB::table('customer_profiles')->whereColumn('photo_media_file_id', 'verification_photo_media_file_id')
            ->update(['photo_media_file_id' => null]);
    }

    public function down(): void
    {
        DB::table('customer_profiles')->whereNull('photo_media_file_id')->whereNotNull('verification_photo_media_file_id')
            ->update(['photo_media_file_id' => DB::raw('verification_photo_media_file_id')]);

        Schema::table('customer_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verification_photo_media_file_id');
        });
    }
};
