<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Modules\Access\Models\Permission;
use App\Modules\Access\Models\Role;
use App\Modules\Identity\Enums\UserType;
use App\Modules\Identity\Models\AdminProfile;
use App\Modules\Identity\Models\CustomerProfile;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\Concerns\AssertsDatabaseRules;
use Tests\TestCase;

class IdentityAndAccessTest extends TestCase
{
    use AssertsDatabaseRules;
    use RefreshDatabase;

    public function test_customer_and_admin_users_get_their_matching_profile(): void
    {
        $customer = User::factory()->customer()->create();
        $admin = User::factory()->admin()->create();

        $this->assertSame(UserType::Customer, $customer->type);
        $this->assertInstanceOf(CustomerProfile::class, $customer->customerProfile);
        $this->assertNull($customer->adminProfile);
        $this->assertInstanceOf(AdminProfile::class, $admin->adminProfile);
        $this->assertNull($admin->customerProfile);
    }

    public function test_a_profile_can_only_exist_for_a_user_of_the_matching_type(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();

        $this->assertDatabaseRejects(
            fn () => CustomerProfile::factory()->create(['user_id' => $admin->id]),
            'customer profile on an admin account',
        );
        $this->assertDatabaseRejects(
            fn () => AdminProfile::factory()->create(['user_id' => $customer->id]),
            'admin profile on a customer account',
        );
    }

    public function test_profile_type_discriminator_is_constrained(): void
    {
        $admin = User::factory()->create(['type' => UserType::Admin]);

        $this->assertDatabaseRejects(fn () => DB::table('customer_profiles')->insert([
            'user_id' => $admin->id, 'user_type' => 'admin', 'first_name' => 'A', 'last_name' => 'B',
        ]), 'CHECK user_type = customer');
    }

    public function test_user_type_cannot_change_in_code_or_in_sql(): void
    {
        $customer = User::factory()->customer()->create();

        $customer->type = UserType::Admin;
        $this->assertThrows(fn () => $customer->save(), LogicException::class);

        // The raw-SQL route is blocked too: the profile's composite FK is ON UPDATE RESTRICT.
        $this->assertDatabaseRejects(
            fn () => DB::table('users')->where('id', $customer->id)->update(['type' => 'admin']),
            'composite FK ON UPDATE RESTRICT',
        );
    }

    public function test_email_is_unique_case_insensitively_and_phone_is_unique(): void
    {
        User::factory()->create(['email' => 'Member@Example.test', 'phone' => '+94771234567']);

        $this->assertDatabaseRejects(fn () => User::factory()->create(['email' => 'member@example.TEST']), 'email');
        $this->assertDatabaseRejects(fn () => User::factory()->create(['phone' => '+94771234567']), 'phone');
        User::factory()->create(['phone' => null]);
        User::factory()->create(['phone' => null]); // NULL phones never collide
        $this->assertTrue(true);
    }

    public function test_users_with_a_profile_cannot_be_deleted(): void
    {
        $customer = User::factory()->customer()->create();

        $this->assertDatabaseRejects(fn () => DB::table('users')->where('id', $customer->id)->delete());
    }

    public function test_roles_can_only_be_assigned_to_admin_accounts(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();
        $role = Role::factory()->create();

        $admin->adminProfile->roles()->attach($role->id);
        $this->assertTrue($admin->adminProfile->roles()->whereKey($role->id)->exists());

        $this->assertDatabaseRejects(
            fn () => DB::table('user_roles')->insert(['user_id' => $customer->id, 'role_id' => $role->id]),
            'role for a customer',
        );
    }

    public function test_a_role_in_use_cannot_be_deleted_but_unused_roles_take_their_permissions_with_them(): void
    {
        $admin = User::factory()->admin()->create();
        $inUse = Role::factory()->create();
        $unused = Role::factory()->create();
        $permission = Permission::query()->create(['name' => 'demo.read', 'group' => 'demo']);
        $unused->permissions()->attach($permission->id);
        $admin->adminProfile->roles()->attach($inUse->id);

        $this->assertDatabaseRejects(fn () => $inUse->delete(), 'role assigned to an admin');

        $unused->delete();
        $this->assertDatabaseMissing('role_permissions', ['role_id' => $unused->id]);
        $this->assertDatabaseHas('permissions', ['id' => $permission->id]);
    }

    public function test_an_admin_account_cannot_hold_a_membership(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertDatabaseRejects(fn () => Membership::factory()->create(['customer_id' => $admin->id]));
    }

    public function test_sensitive_attributes_are_hidden_and_mfa_secrets_are_encrypted_at_rest(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->adminProfile->forceFill(['mfa_secret' => 'JBSWY3DPEHPK3PXP'])->save();

        $this->assertArrayNotHasKey('password', $admin->toArray());
        $this->assertArrayNotHasKey('remember_token', $admin->toArray());
        $this->assertArrayNotHasKey('mfa_secret', $admin->adminProfile->fresh()->toArray());

        $raw = DB::table('admin_profiles')->where('user_id', $admin->id)->value('mfa_secret');
        $this->assertNotSame('JBSWY3DPEHPK3PXP', $raw);
        $this->assertSame('JBSWY3DPEHPK3PXP', $admin->adminProfile->fresh()->mfa_secret);
    }

    public function test_public_id_is_a_ulid_set_once_and_not_mass_assignable(): void
    {
        // Strict models throw instead of silently dropping attributes that are not fillable.
        $this->assertThrows(fn () => (new User)->fill(['public_id' => 'ATTACKER']), MassAssignmentException::class);
        $this->assertThrows(fn () => (new User)->fill(['type' => 'admin']), MassAssignmentException::class);
        $this->assertThrows(fn () => (new User)->fill(['status' => 'active']), MassAssignmentException::class);

        $user = (new User)->forceFill(['type' => 'customer'])->fill(['email' => 'x@example.test', 'password' => 'secret-password']);
        $user->save();

        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', $user->public_id);
        $this->assertSame('public_id', $user->getRouteKeyName());
    }
}
