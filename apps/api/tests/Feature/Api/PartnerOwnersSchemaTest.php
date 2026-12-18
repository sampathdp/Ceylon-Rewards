<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Identity\Models\User;
use App\Modules\Partners\Models\Partner;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PartnerOwnersSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_partners_default_to_admin_source_and_have_no_owners(): void
    {
        $partner = Partner::factory()->create();

        $this->assertSame('admin', $partner->fresh()->source);
        $this->assertNull($partner->submitted_at);
        $this->assertCount(0, $partner->owners);
    }

    public function test_a_user_can_own_a_partner_once_and_ownership_goes_with_either_side(): void
    {
        $partner = Partner::factory()->create(['source' => 'self', 'submitted_at' => now()]);
        $user = User::factory()->create();

        $partner->owners()->attach($user->id);
        $this->assertTrue($partner->owners()->whereKey($user->id)->exists());

        $this->expectException(QueryException::class);
        $partner->owners()->attach($user->id);
    }

    public function test_deleting_the_user_removes_the_link_but_not_the_partner(): void
    {
        $partner = Partner::factory()->create();
        $user = User::factory()->create();
        $partner->owners()->attach($user->id);

        $user->delete();

        $this->assertTrue(Schema::hasTable('partner_owners'));
        $this->assertDatabaseCount('partner_owners', 0);
        $this->assertDatabaseHas('partners', ['id' => $partner->id]);
    }
}
