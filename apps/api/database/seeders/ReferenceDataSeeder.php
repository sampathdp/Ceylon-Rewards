<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Access\Enums\Ability;
use App\Modules\Access\Models\Permission;
use App\Modules\Access\Models\Role;
use App\Modules\Geography\Models\District;
use App\Modules\Geography\Models\Province;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Real, non-fictional reference data every environment needs: Sri Lankan
 * provinces and districts, admin permissions and the three launch roles.
 * Idempotent (safe to run on every deploy).
 *
 * Permissions come from the Ability enum (the single source of truth); the admin
 * app's permissions.ts is checked against it by a test.
 */
class ReferenceDataSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    private const GEOGRAPHY = [
        'Western' => ['Colombo', 'Gampaha', 'Kalutara'],
        'Central' => ['Kandy', 'Matale', 'Nuwara Eliya'],
        'Southern' => ['Galle', 'Matara', 'Hambantota'],
        'Northern' => ['Jaffna', 'Kilinochchi', 'Mannar', 'Vavuniya', 'Mullaitivu'],
        'Eastern' => ['Batticaloa', 'Ampara', 'Trincomalee'],
        'North Western' => ['Kurunegala', 'Puttalam'],
        'North Central' => ['Anuradhapura', 'Polonnaruwa'],
        'Uva' => ['Badulla', 'Monaragala'],
        'Sabaragamuwa' => ['Ratnapura', 'Kegalle'],
    ];

    /** Content Manager: website content and media, read-only on the partner network. */
    private const CONTENT_MANAGER = [
        Ability::DashboardView, Ability::ContentView, Ability::ContentUpdate, Ability::MediaManage,
        Ability::PartnersView, Ability::OffersView, Ability::AgreementsView,
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->geography();
            $this->access();
        });
    }

    private function geography(): void
    {
        foreach (self::GEOGRAPHY as $provinceName => $districts) {
            $province = Province::query()->firstOrCreate(['name' => $provinceName]);

            foreach ($districts as $name) {
                District::query()->updateOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name, 'province_id' => $province->id],
                );
            }
        }
    }

    private function access(): void
    {
        foreach (Ability::cases() as $ability) {
            Permission::query()->updateOrCreate(['name' => $ability->value], ['group' => $ability->group()]);
        }

        $all = Ability::cases();
        $roles = [
            'super_admin' => ['Super Admin', 'Full access, including admin users, roles and settings.', $all],
            'admin' => ['Admin', 'Day-to-day operations. Cannot manage admin users, roles or change settings.',
                array_values(array_filter($all, static fn (Ability $a): bool => ! $a->isPrivileged()))],
            'content_manager' => ['Content Manager', 'Website content and media; read-only on the partner network.', self::CONTENT_MANAGER],
        ];

        foreach ($roles as $name => [$label, $description, $abilities]) {
            $role = Role::query()->updateOrCreate(['name' => $name], [
                'label' => $label,
                'description' => $description,
                'is_system' => true,
            ]);

            $role->permissions()->sync(
                Permission::query()->whereIn('name', array_map(static fn (Ability $a): string => $a->value, $abilities))->pluck('id'),
            );
        }
    }
}
