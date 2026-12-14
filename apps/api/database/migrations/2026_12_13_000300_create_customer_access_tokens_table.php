<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Bearer tokens for the customer mobile app (ADR-0016 deferred these "until the mobile app").
 * Only a SHA-256 hash of each token is stored; the raw token is shown once, at sign-in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_access_tokens', function (Blueprint $table) {
            $table->comment('Customer mobile-app sign-ins. One row per device; the token itself is never stored, only its SHA-256 hash.');
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique('uq_customer_access_tokens_hash');
            $table->string('name', 100)->comment('Device label the app sent at sign-in, e.g. "Pixel 8"');
            $table->dateTime('last_used_at');
            $table->dateTime('expires_at')->comment('Absolute end; the idle limit is enforced from last_used_at');
            $table->timestamps();

            $table->index(['user_id', 'last_used_at'], 'idx_customer_access_tokens_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_access_tokens');
    }
};
