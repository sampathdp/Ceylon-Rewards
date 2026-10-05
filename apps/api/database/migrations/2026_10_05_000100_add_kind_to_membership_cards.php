<?php

use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A membership can hold one physical card AND one digital card at the same time.
 *
 * Before this, "one ACTIVE card per membership" meant showing the digital QR (which
 * issues a new credential) would silently kill a printed card. Credentials are stored
 * only as hashes and cannot be re-displayed, so the two must be separate rows. The
 * rule is now "at most one ACTIVE card per membership per kind".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membership_cards', function (Blueprint $table) {
            $table->string('kind', 10)->default('digital')->after('membership_id')->comment('physical | digital: the card the partner scans is either a printed/NFC card or the member\'s phone');
        });
        Check::in('membership_cards', 'kind', ['physical', 'digital']);

        // The new unique index first: the membership_id foreign key needs an index at all times.
        Schema::table('membership_cards', function (Blueprint $table) {
            $table->unique(['membership_id', 'kind', 'live_slot'], 'uq_membership_cards_membership_kind_live');
        });
        Schema::table('membership_cards', function (Blueprint $table) {
            $table->dropUnique('uq_membership_cards_membership_live');
        });
    }

    public function down(): void
    {
        Schema::table('membership_cards', function (Blueprint $table) {
            $table->unique(['membership_id', 'live_slot'], 'uq_membership_cards_membership_live');
        });
        Schema::table('membership_cards', function (Blueprint $table) {
            $table->dropUnique('uq_membership_cards_membership_kind_live');
        });
        DB::statement('ALTER TABLE `membership_cards` DROP CONSTRAINT `chk_membership_cards_kind`');
        Schema::table('membership_cards', function (Blueprint $table) {
            $table->dropColumn('kind');
        });
    }
};
