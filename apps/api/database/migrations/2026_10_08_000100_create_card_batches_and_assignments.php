<?php

use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pre-manufactured cards: a batch of cards exists (UNASSIGNED, no member) before any
 * customer holds one, and is assigned to a membership later.
 *
 * Backward compatible: existing rows keep their membership and status. `membership_id`
 * becomes nullable and a new `unassigned` status is added; the database guarantees that a
 * card has a membership exactly when it is not unassigned. Who held a card, and when, is
 * kept in `card_assignments` (only the `unassigned_*` columns are filled in later).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_batches', function (Blueprint $table) {
            $table->comment('A production run of physical cards (e.g. CR-BATCH-2026-001). Never deleted.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_card_batches_public_id');
            $table->string('batch_code', 30)->unique('uq_card_batches_code');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('generated_count')->default(0);
            $table->string('manufacturer', 120)->nullable();
            $table->string('notes', 1000)->nullable();
            $table->string('status', 20)->default('generated')->comment('generated | exported | production | received | completed');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('exported_at')->nullable();
            $table->foreignId('exported_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('status', 'idx_card_batches_status');
        });
        Check::in('card_batches', 'status', ['generated', 'exported', 'production', 'received', 'completed']);
        Check::add('card_batches', 'quantity', '`quantity` > 0');

        Schema::table('membership_cards', function (Blueprint $table) {
            $table->unsignedBigInteger('membership_id')->nullable()->change();
            $table->foreignId('card_batch_id')->nullable()->after('membership_id')->constrained('card_batches')->restrictOnDelete();
            $table->dateTime('assigned_at')->nullable()->after('activated_at')->comment('When the card was last given to its membership');
            $table->index('status', 'idx_membership_cards_status');
        });

        DB::statement('ALTER TABLE `membership_cards` DROP CONSTRAINT `chk_membership_cards_status`');
        Check::in('membership_cards', 'status', ['unassigned', 'pending', 'active', 'blocked', 'lost', 'replaced']);
        Check::add('membership_cards', 'assigned_link', "(`status` = 'unassigned') = (`membership_id` IS NULL)");

        DB::statement('ALTER TABLE `membership_card_events` DROP CONSTRAINT `chk_membership_card_events_event`');
        Check::in('membership_card_events', 'event', ['issued', 'activated', 'blocked', 'unblocked', 'marked_lost', 'replaced', 'credential_rotated', 'assigned', 'unassigned']);

        Schema::create('card_assignments', function (Blueprint $table) {
            $table->comment('Who held a physical card and when. A card has at most one open row; closing it keeps the history. Never deleted.');
            $table->id();
            $table->foreignId('membership_card_id')->constrained('membership_cards')->restrictOnDelete();
            $table->foreignId('membership_id')->constrained('memberships')->restrictOnDelete();
            $table->unsignedTinyInteger('open_slot')->nullable()->storedAs('IF(`unassigned_at` IS NULL, 1, NULL)')
                ->comment('Generated; at most one open assignment per card');
            $table->dateTime('assigned_at');
            $table->dateTime('unassigned_at')->nullable();
            $table->foreignId('assigned_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('unassigned_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('end_reason', 20)->nullable()->comment('unassigned | replaced | lost | blocked');
            $table->string('reason', 500)->nullable();
            $table->timestamps();

            $table->unique(['membership_card_id', 'open_slot'], 'uq_card_assignments_card_open');
            $table->index(['membership_id', 'assigned_at'], 'idx_card_assignments_membership_time');
            $table->index('assigned_at', 'idx_card_assignments_time');
        });
        Check::add('card_assignments', 'window', '`unassigned_at` IS NULL OR `unassigned_at` >= `assigned_at`');
    }

    public function down(): void
    {
        Schema::dropIfExists('card_assignments');

        DB::statement('ALTER TABLE `membership_card_events` DROP CONSTRAINT `chk_membership_card_events_event`');
        Check::in('membership_card_events', 'event', ['issued', 'activated', 'blocked', 'unblocked', 'marked_lost', 'replaced', 'credential_rotated']);

        DB::statement('ALTER TABLE `membership_cards` DROP CONSTRAINT `chk_membership_cards_assigned_link`');
        DB::statement('ALTER TABLE `membership_cards` DROP CONSTRAINT `chk_membership_cards_status`');
        Check::in('membership_cards', 'status', ['pending', 'active', 'blocked', 'lost', 'replaced']);

        Schema::table('membership_cards', function (Blueprint $table) {
            $table->dropIndex('idx_membership_cards_status');
            $table->dropConstrainedForeignId('card_batch_id');
            $table->dropColumn('assigned_at');
        });

        Schema::dropIfExists('card_batches');
    }
};
