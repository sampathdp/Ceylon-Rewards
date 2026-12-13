<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    public function test_subscription_is_stored_and_duplicates_are_idempotent(): void
    {
        $this->postJson('/api/v1/public/newsletter', ['email' => '  Member@Example.Test  '])
            ->assertStatus(202)->assertJsonPath('data.accepted', true);
        $this->postJson('/api/v1/public/newsletter', ['email' => 'member@example.test'])
            ->assertStatus(202)->assertJsonPath('data.accepted', true);
        $this->assertSame(1, DB::table('newsletter_subscriptions')->count());
        $this->assertDatabaseHas('newsletter_subscriptions', ['email' => 'member@example.test']);
    }

    public function test_invalid_email_is_rejected(): void
    {
        $this->postJson('/api/v1/public/newsletter', ['email' => 'not-an-email'])->assertStatus(422);
        $this->assertSame(0, DB::table('newsletter_subscriptions')->count());
    }

    public function test_storage_failure_never_returns_success(): void
    {
        Schema::drop('newsletter_subscriptions'); // the isolated test database is rebuilt for the next test
        $this->postJson('/api/v1/public/newsletter', ['email' => 'member@example.test'])->assertStatus(500);
    }
}
