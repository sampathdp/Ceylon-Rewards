<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Every card of a new batch gets its own registration link (exported with the batch). The member who
 * registers with it is given that card when their membership gets one (AssignNextStockCard). A card
 * link has no time limit: it ends when someone registers with it, or when the card goes to someone
 * else. Deleting the card only detaches it from the invite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_invites', function (Blueprint $table) {
            $table->foreignId('membership_card_id')->nullable()->after('name')->constrained('membership_cards')->nullOnDelete()
                ->comment('The card this link came with; given to whoever registers with it');
            $table->dateTime('expires_at')->nullable()->comment('NULL: no time limit (card links)')->change();
        });
    }

    public function down(): void
    {
        Schema::table('organization_invites', function (Blueprint $table) {
            $table->dropConstrainedForeignId('membership_card_id');
        });
        DB::table('organization_invites')->whereNull('expires_at')->update(['expires_at' => now()]);
        Schema::table('organization_invites', function (Blueprint $table) {
            $table->dateTime('expires_at')->nullable(false)->change();
        });
    }
};
