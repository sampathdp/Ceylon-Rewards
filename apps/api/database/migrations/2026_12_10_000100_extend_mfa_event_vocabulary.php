<?php

declare(strict_types=1);

use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_profiles', function (Blueprint $table): void {
            $table->unsignedInteger('mfa_version')->default(0);
        });
        DB::statement('ALTER TABLE `authentication_events` DROP CHECK `chk_authentication_events_event`');
        Check::in('authentication_events', 'event', [
            'login_succeeded', 'login_failed', 'logout', 'password_reset_requested', 'password_changed',
            'mfa_enrolled', 'mfa_failed', 'mfa_verified', 'mfa_recovery_used', 'mfa_reset', 'account_locked',
        ]);
    }

    public function down(): void
    {
        Schema::table('admin_profiles', function (Blueprint $table): void {
            $table->dropColumn('mfa_version');
        });
        DB::statement('ALTER TABLE `authentication_events` DROP CHECK `chk_authentication_events_event`');
        Check::in('authentication_events', 'event', [
            'login_succeeded', 'login_failed', 'logout', 'password_reset_requested', 'password_changed',
            'mfa_enrolled', 'mfa_failed', 'account_locked',
        ]);
    }
};
