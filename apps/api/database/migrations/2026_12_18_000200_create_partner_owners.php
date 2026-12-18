<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Self-service business profiles: a signed-in user can submit their own business. It is created as a
 * `draft` partner (never public) and an admin moves it to `active` to approve it. `partner_owners` links
 * the submitting user to the partner so they can edit only their own business; `source` tells admin
 * which partners came from self-registration and need review.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_owners', function (Blueprint $table) {
            $table->comment('Users who may manage a partner themselves (self-registered business profiles).');
            $table->id();
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['partner_id', 'user_id'], 'uq_partner_owners_partner_user');
            $table->index('user_id', 'idx_partner_owners_user');
        });

        Schema::table('partners', function (Blueprint $table) {
            $table->string('source', 20)->default('admin')->after('status')
                ->comment('admin | self: who created the profile; self ones start as draft and need approval');
            $table->dateTime('submitted_at')->nullable()->after('source')
                ->comment('When the owner submitted a self-registered profile for review');
            $table->index(['source', 'status'], 'idx_partners_source_status');
        });
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->dropIndex('idx_partners_source_status');
            $table->dropColumn(['source', 'submitted_at']);
        });
        Schema::dropIfExists('partner_owners');
    }
};
