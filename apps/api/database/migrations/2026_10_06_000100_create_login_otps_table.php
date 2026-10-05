<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dateTime('phone_verified_at')->nullable()->after('phone');
        });

        Schema::create('login_otps', function (Blueprint $table) {
            $table->comment('One-time SMS codes for phone login. Only a hash of the code is stored; rows are single-use and short-lived.');
            $table->id();
            $table->string('phone', 20)->index('idx_login_otps_phone');
            $table->string('code_hash')->comment('HMAC of the code; never the code itself');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('expires_at');
            $table->dateTime('consumed_at')->nullable();
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_otps');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('phone_verified_at');
        });
    }
};
