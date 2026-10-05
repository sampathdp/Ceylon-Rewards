<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Modules\Communication\Models\Notification;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/**
 * IDOR / BOLA: a user must never reach another user's objects by changing an id,
 * and "not yours" must be indistinguishable from "does not exist".
 */
class ObjectAccessTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    private User $alice;

    private User $bob;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        $this->alice = $this->customer('alice@example.test');
        $this->bob = $this->customer('bob@example.test');
    }

    private function inbox(User $user, string $subject, bool $read = false): Notification
    {
        $n = Notification::create(['user_id' => $user->id, 'channel' => 'in_app', 'type' => 'test.message', 'subject' => $subject, 'body' => 'Private body for '.$user->email]);
        if ($read) {
            $n->forceFill(['read_at' => now()])->save();
        }

        return $n;
    }

    public function test_a_customer_sees_only_their_own_notifications(): void
    {
        $this->inbox($this->alice, 'For Alice');
        $this->inbox($this->bob, 'For Bob');

        $response = $this->actingAsCustomer($this->alice)->getJson('/api/v1/me/notifications')->assertOk();

        $this->assertSame(['For Alice'], collect($response->json('data'))->pluck('subject')->all());
        $this->assertStringNotContainsString('bob@example.test', $response->getContent());
    }

    public function test_marking_another_customers_notification_is_not_found_and_changes_nothing(): void
    {
        $bobs = $this->inbox($this->bob, 'For Bob');

        $this->actingAsCustomer($this->alice)
            ->postJson('/api/v1/me/notifications/'.$bobs->public_id.'/read')
            ->assertNotFound()
            ->assertJsonPath('code', 'not_found');

        $this->assertNull($bobs->fresh()->read_at);
    }

    public function test_a_customer_can_mark_their_own_notification_read(): void
    {
        $mine = $this->inbox($this->alice, 'Mine');

        $this->actingAsCustomer($this->alice)
            ->postJson('/api/v1/me/notifications/'.$mine->public_id.'/read')
            ->assertOk()->assertJsonPath('data.read', true)->assertJsonPath('data.id', $mine->public_id)
            ->assertJsonMissingPath('data.user_id');
        $this->assertNotNull($mine->fresh()->read_at);
    }

    public function test_numeric_ids_and_guessed_ids_never_resolve(): void
    {
        $bobs = $this->inbox($this->bob, 'For Bob');
        $this->actingAsCustomer($this->alice);

        $this->postJson('/api/v1/me/notifications/'.$bobs->id.'/read')->assertNotFound();
        $this->postJson('/api/v1/me/notifications/01ARZ3NDEKTSV4RRFFQ69G5FAV/read')->assertNotFound();
        $this->postJson('/api/v1/me/notifications/%27%20OR%201%3D1--/read')->assertNotFound();
        $this->assertNull($bobs->fresh()->read_at);
    }

    public function test_the_policy_is_an_independent_second_check(): void
    {
        $bobs = $this->inbox($this->bob, 'For Bob');
        $alices = $this->inbox($this->alice, 'For Alice');

        $this->assertTrue(Gate::forUser($this->alice)->allows('update', $alices));
        $this->assertFalse(Gate::forUser($this->alice)->allows('update', $bobs));
        $this->assertFalse(Gate::forUser($this->alice)->allows('view', $bobs));
    }

    public function test_me_endpoints_ignore_ids_supplied_by_the_client(): void
    {
        $this->actingAsCustomer($this->alice)->patchJson('/api/v1/me?id='.$this->bob->public_id.'&user_id='.$this->bob->id, [
            'id' => $this->bob->public_id, 'user_id' => $this->bob->id, 'customer_id' => $this->bob->id,
            'email' => 'stolen@example.test', 'first_name' => 'Changed',
        ])->assertOk()->assertJsonPath('data.id', $this->alice->public_id)->assertJsonPath('data.first_name', 'Changed');

        $this->assertSame('alice@example.test', $this->alice->fresh()->email);
        $this->assertSame('bob@example.test', $this->bob->fresh()->email);
        $this->assertNotSame('Changed', $this->bob->fresh()->customerProfile->first_name);
    }

    public function test_get_me_always_returns_the_authenticated_user_whatever_the_query(): void
    {
        $this->actingAsCustomer($this->alice)->getJson('/api/v1/me?id='.$this->bob->public_id)
            ->assertOk()->assertJsonPath('data.email', 'alice@example.test');
    }

    public function test_a_customer_cannot_read_or_act_on_other_customers_through_admin_routes(): void
    {
        $this->actingAsCustomer($this->alice);

        $this->getJson('/api/v1/admin/customers/'.$this->bob->public_id)->assertUnauthorized();
        $this->postJson('/api/v1/admin/customers/'.$this->bob->public_id.'/suspension')->assertUnauthorized();
        $this->assertSame('active', $this->bob->fresh()->status->value);
    }

    public function test_responses_never_expose_internal_ids_or_secrets(): void
    {
        $this->inbox($this->alice, 'Hello');
        $super = $this->admin('super_admin');

        $payloads = [
            $this->actingAsCustomer($this->alice)->getJson('/api/v1/me')->getContent(),
            $this->actingAsCustomer($this->alice)->getJson('/api/v1/me/notifications')->getContent(),
            $this->actingAsAdmin($super)->getJson('/api/v1/admin/customers')->getContent(),
            $this->actingAsAdmin($super)->getJson('/api/v1/admin/users')->getContent(),
            $this->actingAsAdmin($super)->getJson('/api/v1/admin/auth/me')->getContent(),
        ];

        foreach ($payloads as $body) {
            $this->assertDoesNotMatchRegularExpression('/"(id|user_id|customer_id)":\s*\d+/', $body, 'numeric internal id leaked');
            foreach (['password', 'remember_token', 'mfa_secret', 'argon2id', '$argon2'] as $secret) {
                $this->assertStringNotContainsString($secret, $body);
            }
        }
    }

    public function test_a_suspended_customers_session_stops_working_immediately(): void
    {
        $cookies = $this->signIn('customer', $this->alice->email);
        $this->browser($cookies)->getJson('/api/v1/me')->assertOk();

        $admin = $this->admin('admin');
        $this->actingAsAdmin($admin)->postJson('/api/v1/admin/customers/'.$this->alice->public_id.'/suspension', ['reason' => 'abuse'])->assertOk();

        $this->browser($cookies)->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => $this->alice->email, 'password' => self::PASSWORD])->assertUnauthorized();

        $this->actingAsAdmin($admin)->deleteJson('/api/v1/admin/customers/'.$this->alice->public_id.'/suspension')->assertOk();
        $this->postJson('/api/v1/auth/login', ['email' => $this->alice->email, 'password' => self::PASSWORD])->assertOk();
    }

    public function test_admin_customer_filters_do_not_allow_injection(): void
    {
        $admin = $this->admin('admin');
        $this->actingAsAdmin($admin);

        foreach (["' OR 1=1 --", '1; DROP TABLE users', '%', '<script>', str_repeat('a', 500)] as $evil) {
            // A filter value outside its allow-list is a validation error, never SQL.
            $this->getJson('/api/v1/admin/customers?'.http_build_query(['status' => $evil]))->assertUnprocessable();
            // A search term is only ever a bound parameter (wildcards escaped), so it is safe and simply matches nothing.
            $this->getJson('/api/v1/admin/customers?'.http_build_query(['q' => $evil]))->assertStatus(strlen($evil) < 2 || strlen($evil) > 100 ? 422 : 200);
        }
        $this->getJson('/api/v1/admin/customers?'.http_build_query(['q' => ['x']]))->assertUnprocessable(); // non-scalar search is rejected
        $this->assertDatabaseHas('users', ['email' => 'alice@example.test']);
    }
}
