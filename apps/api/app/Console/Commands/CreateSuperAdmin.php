<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Access\Models\Role;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Enums\UserType;
use App\Modules\Identity\Models\AdminProfile;
use App\Modules\Identity\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates the first Super Admin on a host that has no way to sign in yet (there is no public sign-up
 * for admins). The password is generated here, printed once and never stored in plain text; change it
 * after the first sign-in.
 */
final class CreateSuperAdmin extends Command
{
    protected $signature = 'admin:create-super {email : Sign-in email} {--name=Super Admin : Display name}';

    protected $description = 'Create a Super Admin account with a generated one-time password';

    public function handle(AuditLogger $audit): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('That is not a valid email address.');

            return self::FAILURE;
        }
        if (User::query()->where('email', $email)->exists()) {
            $this->error('An account with that email already exists.');

            return self::FAILURE;
        }

        $roleId = Role::query()->where('name', 'super_admin')->value('id');
        if ($roleId === null) {
            $this->error('The super_admin role does not exist. Run the reference data seeder first (php artisan db:seed --class=ReferenceDataSeeder).');

            return self::FAILURE;
        }

        $password = Str::password(20, symbols: false);

        DB::transaction(function () use ($email, $password, $roleId, $audit): void {
            $user = (new User)->forceFill([
                'type' => UserType::Admin,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ])->fill(['email' => $email, 'password' => $password]);
            $user->save();

            $profile = (new AdminProfile)->forceFill(['user_id' => $user->id, 'user_type' => 'admin'])->fill([
                'display_name' => (string) $this->option('name'),
            ]);
            $profile->save();
            $profile->roles()->attach($roleId);

            $audit->record('admin_user.created', $user, null, ['email' => $email, 'roles' => ['super_admin'], 'via' => 'cli']);
        });

        $this->info('Super Admin created.');
        $this->line("Email:    {$email}");
        $this->line("Password: {$password}");
        $this->warn('Shown once. Sign in and change it now.');

        return self::SUCCESS;
    }
}
