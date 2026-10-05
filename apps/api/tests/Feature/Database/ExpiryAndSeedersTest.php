<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Modules\Access\Enums\Ability;
use App\Modules\Access\Models\Role;
use App\Modules\Geography\Models\District;
use App\Modules\Geography\Models\Province;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Actions\ExpireDueMemberships;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Modules\Partners\Models\Partner;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ExpiryAndSeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_memberships_expire_with_a_history_row_and_only_once(): void
    {
        $lapsed = Membership::factory()->lapsed()->create();
        $current = Membership::factory()->create();

        $this->assertSame(1, app(ExpireDueMemberships::class)());
        $this->assertSame(0, app(ExpireDueMemberships::class)());

        $this->assertSame(MembershipStatus::Expired, $lapsed->fresh()->status);
        $this->assertSame(MembershipStatus::Active, $current->fresh()->status);

        $row = $lapsed->statusHistory()->sole();
        $this->assertSame(MembershipStatus::Active, $row->from_status);
        $this->assertSame(MembershipStatus::Expired, $row->to_status);
        $this->assertNull($row->changed_by_user_id, 'expiry is a system action');
    }

    public function test_expiry_command_runs_every_job(): void
    {
        Membership::factory()->lapsed()->create();

        $this->artisan('records:expire')
            ->expectsOutputToContain('Memberships expired')
            ->assertSuccessful();

        $this->assertSame(0, Membership::query()->dueForExpiry()->count());
    }

    public function test_expiry_is_scheduled(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('records:expire')->assertSuccessful();
    }

    public function test_reference_seeder_is_idempotent_and_complete(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $this->seed(ReferenceDataSeeder::class);

        $this->assertSame(9, Province::query()->count());
        $this->assertSame(25, District::query()->count());
        $this->assertSame('Western', District::query()->where('slug', 'colombo')->first()->province->name);

        $permissions = fn (string $role) => Role::query()->where('name', $role)->first()->permissions()->pluck('name')->all();
        $this->assertSame(count(Ability::cases()), count($permissions('super_admin')));
        $this->assertContains('roles.manage', $permissions('super_admin'));
        $this->assertNotContains('roles.manage', $permissions('admin'));
        $this->assertContains('partners.update', $permissions('admin'));
        $this->assertContains('customers.suspend', $permissions('admin'));
        $this->assertNotContains('users.manage', $permissions('admin'));
        $this->assertNotContains('partners.update', $permissions('content_manager'));
        $this->assertNotContains('customers.view', $permissions('content_manager'));
        $this->assertContains('content.update', $permissions('content_manager'));
    }

    public function test_demo_seeder_creates_only_clearly_fictional_data(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->assertGreaterThanOrEqual(10, Partner::query()->count());
        Partner::query()->each(function (Partner $partner): void {
            $this->assertStringStartsWith('Demo Partner', $partner->business_name);
            $this->assertStringStartsWith('demo-', $partner->slug);
        });
        User::query()->each(fn (User $u) => $this->assertStringEndsWith('@example.test', $u->email));

        $admin = User::query()->where('email', 'admin@example.test')->firstOrFail();
        $this->assertTrue($admin->adminProfile->roles()->where('name', 'super_admin')->exists());
        $this->assertSame(6, Membership::query()->entitled()->count());
    }

    public function test_demo_data_never_seeds_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        (new DemoDataSeeder)->run();
    }

    public function test_database_seeder_skips_demo_data_outside_local_and_staging(): void
    {
        $this->app['env'] = 'testing';
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, Partner::query()->count());
        $this->assertSame(25, District::query()->count());
    }
}
