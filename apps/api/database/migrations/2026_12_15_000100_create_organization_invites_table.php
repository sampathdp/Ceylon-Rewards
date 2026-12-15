<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Single-use registration links. An admin creates one for an organization (optionally for one
 * email address); the customer registers through it into that organization, even when the
 * organization's public registration is closed. Only a SHA-256 hash of the link secret is stored:
 * the link itself is shown once, when it is created.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_invites', function (Blueprint $table) {
            $table->comment('Single-use registration links into one organization. Only the SHA-256 hash of the link secret is stored.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_organization_invites_public_id');
            $table->foreignId('organization_id')->constrained('organizations')->restrictOnDelete();
            $table->char('token_hash', 64)->unique('uq_organization_invites_token_hash');
            $table->string('email', 254)->nullable()->comment('When set, only this email address can register with the link');
            $table->string('name', 120)->nullable()->comment('Who the invite is for; shown to admins only');
            $table->dateTime('expires_at');
            $table->dateTime('emailed_at')->nullable()->comment('When the link was emailed to `email`, if it was');
            $table->dateTime('accepted_at')->nullable();
            $table->foreignId('accepted_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('revoked_at')->nullable();
            $table->foreignId('revoked_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['organization_id', 'created_at'], 'idx_organization_invites_history');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_invites');
    }
};
