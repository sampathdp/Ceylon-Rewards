<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Modules\Access\Enums\Ability;
use App\Modules\Access\Models\Permission;
use App\Modules\Access\Models\Role;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/**
 * RBAC end to end: unauthenticated, wrong role, wrong permission, and the rules that
 * stop an admin from escalating privileges. Every endpoint is checked for every role.
 */
class RoleBasedAccessTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    private User $target;

    private User $targetAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        $this->target = $this->customer('target@example.test');
        $this->targetAdmin = $this->admin('content_manager');
    }

    /** The endpoint, by key, as an admin request. */
    private function hit(string $endpoint): TestResponse
    {
        return match ($endpoint) {
            'customers.index' => $this->getJson('/api/v1/admin/customers'),
            'customers.show' => $this->getJson('/api/v1/admin/customers/'.$this->target->public_id),
            'customers.suspend' => $this->postJson('/api/v1/admin/customers/'.$this->target->public_id.'/suspension', ['reason' => 'test']),
            'customers.reinstate' => $this->deleteJson('/api/v1/admin/customers/'.$this->target->public_id.'/suspension'),
            'users.index' => $this->getJson('/api/v1/admin/users'),
            'users.store' => $this->postJson('/api/v1/admin/users', [
                'email' => 'new.admin@example.test', 'password' => 'a long enough passphrase', 'display_name' => 'New Admin', 'roles' => ['content_manager'],
            ]),
            'users.roles' => $this->putJson('/api/v1/admin/users/'.$this->targetAdmin->public_id.'/roles', ['roles' => ['content_manager']]),
            'roles.index' => $this->getJson('/api/v1/admin/roles'),
            'audit.index' => $this->getJson('/api/v1/admin/audit-logs'),
            default => throw new \InvalidArgumentException($endpoint),
        };
    }

    /** @return list<string> */
    private static function endpoints(): array
    {
        return ['customers.index', 'customers.show', 'customers.suspend', 'customers.reinstate', 'users.index', 'users.store', 'users.roles', 'roles.index', 'audit.index'];
    }

    /** @return array<string, array{string}> */
    public static function everyEndpoint(): array
    {
        return array_combine(self::endpoints(), array_map(fn ($e) => [$e], self::endpoints()));
    }

    /** @return array<string, array{string, string, bool}> role -> endpoint -> allowed */
    public static function matrix(): array
    {
        $allowed = [
            'super_admin' => self::endpoints(),
            'admin' => ['customers.index', 'customers.show', 'customers.suspend', 'customers.reinstate', 'users.index', 'roles.index', 'audit.index'],
            'content_manager' => [],
            'no_role' => [],
        ];

        $cases = [];
        foreach ($allowed as $role => $ok) {
            foreach (self::endpoints() as $endpoint) {
                $cases["{$role} -> {$endpoint}"] = [$role, $endpoint, in_array($endpoint, $ok, true)];
            }
        }

        return $cases;
    }

    #[DataProvider('everyEndpoint')]
    public function test_unauthenticated_requests_are_rejected_everywhere(string $endpoint): void
    {
        $this->hit($endpoint)->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
    }

    #[DataProvider('everyEndpoint')]
    public function test_a_customer_cannot_reach_any_admin_endpoint(string $endpoint): void
    {
        $customer = $this->customer('someone@example.test');

        // As a real signed-in customer session...
        $cookies = $this->signIn('customer', $customer->email);
        $this->browser($cookies);
        $this->hit($endpoint)->assertUnauthorized();

        // ...and even when a customer account is forced onto the admin guard.
        $this->actingAsAdmin($customer);
        $this->assertSame(403, $this->hit($endpoint)->status());
    }

    #[DataProvider('matrix')]
    public function test_each_role_can_only_use_the_endpoints_its_permissions_allow(string $role, string $endpoint, bool $allowed): void
    {
        $admin = $this->admin(...($role === 'no_role' ? [] : [$role]));
        $this->actingAsAdmin($admin);

        $response = $this->hit($endpoint);

        if ($allowed) {
            // 409: authorised, but the state change itself is not valid (reinstating an active account).
            $this->assertContains($response->status(), [200, 201, 409], "{$role} should be allowed {$endpoint}, got {$response->status()}");
        } else {
            $response->assertForbidden()->assertJsonPath('code', 'forbidden');
        }
    }

    public function test_permissions_are_checked_per_request_not_cached_in_the_session(): void
    {
        $admin = $this->admin('admin');
        $cookies = $this->signIn('admin', $admin->email);

        $this->browser($cookies)->getJson('/api/v1/admin/customers')->assertOk();

        // Revoke the role. The very next request is refused although the session is still alive.
        $admin->adminProfile->roles()->detach();
        $this->browser($cookies)->getJson('/api/v1/admin/customers')->assertForbidden();
        $this->browser($cookies)->getJson('/api/v1/admin/auth/me')->assertOk()->assertJsonPath('data.abilities', []);
    }

    public function test_abilities_are_the_union_of_roles_and_individual_permissions_do_not_leak_between_them(): void
    {
        $reader = Role::query()->create(['name' => 'customer_reader', 'label' => 'Customer reader']);
        $reader->permissions()->attach(Permission::query()->where('name', 'customers.view')->pluck('id'));
        $admin = $this->admin();
        $admin->adminProfile->roles()->attach($reader->id);
        $admin = $admin->fresh();

        $this->assertSame(['customers.view'], $admin->abilities());
        $this->assertTrue(Gate::forUser($admin)->allows('customers.view'));
        $this->assertFalse(Gate::forUser($admin)->allows('customers.suspend'));
        $this->assertFalse(Gate::forUser($admin)->allows('customers.update'));
        $this->assertFalse(Gate::forUser($admin)->allows('users.manage'));

        $this->actingAsAdmin($admin)->getJson('/api/v1/admin/customers')->assertOk();
        $this->actingAsAdmin($admin)->postJson('/api/v1/admin/customers/'.$this->target->public_id.'/suspension')->assertForbidden();
        $this->actingAsAdmin($admin)->getJson('/api/v1/admin/audit-logs')->assertForbidden();
    }

    public function test_every_ability_has_a_gate_and_unknown_abilities_are_denied(): void
    {
        $super = $this->admin('super_admin');
        $none = $this->admin();

        foreach (Ability::cases() as $ability) {
            $this->assertTrue(Gate::forUser($super)->allows($ability->value), $ability->value);
            $this->assertFalse(Gate::forUser($none)->allows($ability->value), $ability->value);
        }
        $this->assertFalse(Gate::forUser($super)->allows('made.up'), 'unknown abilities are denied, even for a Super Admin');
    }

    public function test_suspended_admin_loses_access_immediately(): void
    {
        $admin = $this->admin('super_admin');
        $cookies = $this->signIn('admin', $admin->email);
        $this->browser($cookies)->getJson('/api/v1/admin/customers')->assertOk();

        $admin->forceFill(['status' => 'suspended'])->save();

        $this->browser($cookies)->getJson('/api/v1/admin/customers')->assertUnauthorized();
    }

    // -- privilege escalation ----------------------------------------------------------

    private function userManager(): User
    {
        $role = Role::query()->create(['name' => 'user_manager', 'label' => 'User manager']);
        $role->permissions()->attach(Permission::query()->whereIn('name', ['users.view', 'users.manage'])->pluck('id'));
        $admin = $this->admin();
        $admin->adminProfile->roles()->attach($role->id);

        return $admin->fresh();
    }

    public function test_an_admin_cannot_grant_a_role_with_permissions_they_do_not_hold(): void
    {
        $manager = $this->userManager();

        $this->actingAsAdmin($manager)
            ->putJson('/api/v1/admin/users/'.$this->targetAdmin->public_id.'/roles', ['roles' => ['super_admin']])
            ->assertForbidden()->assertJsonPath('code', 'role_exceeds_actor_permissions');

        $this->actingAsAdmin($manager)
            ->putJson('/api/v1/admin/users/'.$this->targetAdmin->public_id.'/roles', ['roles' => ['content_manager', 'admin']])
            ->assertForbidden();

        $this->assertSame(['content_manager'], $this->targetAdmin->fresh()->adminProfile->roles->pluck('name')->all());
    }

    public function test_an_admin_cannot_strip_a_role_they_could_not_have_granted(): void
    {
        $manager = $this->userManager();
        $boss = $this->admin('super_admin');

        $this->actingAsAdmin($manager)
            ->putJson('/api/v1/admin/users/'.$boss->public_id.'/roles', ['roles' => []])
            ->assertForbidden()->assertJsonPath('code', 'role_exceeds_actor_permissions');

        $this->assertTrue($boss->fresh()->hasAbility(Ability::UsersManage));
    }

    public function test_nobody_can_change_their_own_roles(): void
    {
        $super = $this->admin('super_admin');

        $this->actingAsAdmin($super)
            ->putJson('/api/v1/admin/users/'.$super->public_id.'/roles', ['roles' => ['content_manager']])
            ->assertForbidden()->assertJsonPath('code', 'cannot_change_own_roles');
    }

    public function test_the_last_super_admin_cannot_be_demoted(): void
    {
        $sole = $this->admin('super_admin');
        // An actor who holds every ability through an ordinary role, so only the "last Super Admin" rule can stop them.
        $everything = Role::query()->create(['name' => 'everything', 'label' => 'Everything']);
        $everything->permissions()->attach(Permission::query()->pluck('id'));
        $actor = $this->admin();
        $actor->adminProfile->roles()->attach($everything->id);

        $this->actingAsAdmin($actor->fresh())
            ->putJson('/api/v1/admin/users/'.$sole->public_id.'/roles', ['roles' => ['admin']])
            ->assertStatus(409)->assertJsonPath('code', 'last_super_admin');

        // With a second Super Admin the same change is allowed.
        $this->admin('super_admin');
        $this->actingAsAdmin($actor->fresh())
            ->putJson('/api/v1/admin/users/'.$sole->public_id.'/roles', ['roles' => ['admin']])
            ->assertOk();
    }

    public function test_creating_an_admin_cannot_smuggle_in_a_higher_role(): void
    {
        $manager = $this->userManager();

        $this->actingAsAdmin($manager)->postJson('/api/v1/admin/users', [
            'email' => 'sneaky@example.test', 'password' => 'a long enough passphrase', 'display_name' => 'Sneaky', 'roles' => ['super_admin'],
        ])->assertForbidden()->assertJsonPath('code', 'role_exceeds_actor_permissions');

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.test']);
        $this->assertDatabaseCount('admin_profiles', 2); // the setUp admin and the manager; nobody new
    }

    public function test_a_super_admin_can_create_an_admin_who_can_then_sign_in(): void
    {
        $super = $this->admin('super_admin');

        $this->actingAsAdmin($super)->postJson('/api/v1/admin/users', [
            'email' => 'Fresh.Admin@Example.test', 'password' => 'a long enough passphrase', 'display_name' => 'Fresh Admin',
            'job_title' => 'Support', 'roles' => ['content_manager'],
        ])->assertCreated()
            ->assertJsonPath('data.email', 'fresh.admin@example.test')
            ->assertJsonPath('data.roles.0.name', 'content_manager')
            ->assertJsonMissingPath('data.password');

        $this->flushSession();
        $this->postJson('/api/v1/admin/auth/login', ['email' => 'fresh.admin@example.test', 'password' => 'a long enough passphrase'])
            ->assertStatus(202)->assertJsonPath('data.mfa_state', 'enroll');
    }

    public function test_admin_route_bindings_are_type_scoped(): void
    {
        $super = $this->admin('super_admin');
        $this->actingAsAdmin($super);

        // An admin's public id on a customer route, and a customer's on an admin-user route: not found.
        $this->postJson('/api/v1/admin/customers/'.$this->targetAdmin->public_id.'/suspension')->assertNotFound();
        $this->getJson('/api/v1/admin/customers/'.$this->targetAdmin->public_id)->assertNotFound();
        $this->putJson('/api/v1/admin/users/'.$this->target->public_id.'/roles', ['roles' => []])->assertNotFound();
        // Numeric ids are never accepted.
        $this->getJson('/api/v1/admin/customers/'.$this->target->id)->assertNotFound();
        $this->assertSame('active', $this->targetAdmin->fresh()->status->value);
    }

    public function test_roles_endpoint_lists_roles_with_their_permissions_and_no_internal_ids(): void
    {
        $this->actingAsAdmin($this->admin('admin'))->getJson('/api/v1/admin/roles')
            ->assertOk()
            ->assertJsonCount(7, 'data')
            ->assertJsonPath('data.0.name', 'admin')
            ->assertJsonMissingPath('data.0.id');
    }
}
