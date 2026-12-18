<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_profiles', function (Blueprint $table) {
            $table->string('nationality', 20)->nullable()->after('last_name')->comment('sri_lankan | foreign');
            $table->string('national_id', 12)->nullable()->after('nationality')->comment('Sri Lankan NIC');
            $table->string('passport_number', 9)->nullable()->after('national_id')->comment('Foreign nationals');
        });
    }

    public function down(): void
    {
        Schema::table('customer_profiles', function (Blueprint $table) {
            $table->dropColumn(['nationality', 'national_id', 'passport_number']);
        });
    }
};
