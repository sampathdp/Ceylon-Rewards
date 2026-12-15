<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A registration link can be made from one stock card: the card is held for whoever registers with
 * the link and given to them when their membership gets a card (AssignNextStockCard). Deleting the
 * card only detaches it from the invite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_invites', function (Blueprint $table) {
            $table->foreignId('membership_card_id')->nullable()->after('name')->constrained('membership_cards')->nullOnDelete()
                ->comment('Stock card reserved for whoever registers with the link; given to them when their membership gets a card');
        });
    }

    public function down(): void
    {
        Schema::table('organization_invites', function (Blueprint $table) {
            $table->dropConstrainedForeignId('membership_card_id');
        });
    }
};
