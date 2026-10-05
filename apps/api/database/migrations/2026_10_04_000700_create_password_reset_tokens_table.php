<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->comment('Single-use, hashed, 60-minute customer password reset tokens (Laravel password broker). One row per email; replaced on each request, deleted on use.');
            $table->string('email')->primary();
            $table->string('token')->comment('Hash of the emailed token; the plain token is never stored');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
    }
};
