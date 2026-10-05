<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Access\Models\Role;
use App\Modules\Cards\Enums\CardEventType;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Models\MembershipCardEvent;
use App\Modules\Geography\Models\District;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Enums\RenewalKind;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Models\MembershipRenewal;
use App\Modules\Membership\Models\MembershipStatusHistory;
use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Offers\Models\SpecialOffer;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerCategory;
use App\Modules\Partners\Models\PartnerLocation;
use Database\Factories\PartnerAgreementFactory;
use Database\Factories\PartnerDiscountFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Clearly fictional development/demo data. Every partner is "Demo Partner N",
 * every plan "Demo Plan", every person is generated, every email ends in
 *
 * @example.test. NOTHING here represents a real Ceylon Rewards partner, member
 * or price. Refuses to run in production.
 *
 * Demo admin login: admin@example.test / password (local only).
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoDataSeeder must never run in production.');
        }

        $this->call(ReferenceDataSeeder::class);

        DB::transaction(function (): void {
            $this->admin();
            $plans = $this->plans();
            $this->partners();
            $this->members($plans);
            SpecialOffer::factory()->count(2)->create();
        });
    }

    private function admin(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.test']);
        $admin->adminProfile?->roles()->attach(Role::query()->where('name', 'super_admin')->value('id'));
    }

    /** @return list<MembershipPlan> */
    private function plans(): array
    {
        $plans = [];
        foreach ([['Demo Plan Standard', 12, 1_000_000], ['Demo Plan Premium', 12, 2_500_000]] as $i => [$name, $months, $price]) {
            $plans[] = MembershipPlan::factory()->create([
                'code' => 'demo-plan-'.($i + 1),
                'name' => $name,
                'duration_months' => $months,
                'price_minor' => $price,
                'sort_order' => $i,
            ]);
        }

        return $plans;
    }

    private function partners(): void
    {
        $categories = PartnerCategory::factory()->count(4)->sequence(
            ['name' => 'Demo Dining', 'slug' => 'demo-dining'],
            ['name' => 'Demo Hotels', 'slug' => 'demo-hotels'],
            ['name' => 'Demo Wellness', 'slug' => 'demo-wellness'],
            ['name' => 'Demo Shopping', 'slug' => 'demo-shopping'],
        )->create();
        $districts = District::query()->get();

        Partner::factory()->active()->count(12)->create()->each(function (Partner $partner, int $i) use ($categories, $districts): void {
            $partner->categories()->attach($categories[$i % 4]->id, ['is_primary' => true]);

            PartnerLocation::factory()->primary()->create([
                'partner_id' => $partner->id,
                'district_id' => $districts->random()->id,
            ]);
            if ($i % 3 === 0) {
                PartnerLocation::factory()->create(['partner_id' => $partner->id, 'district_id' => $districts->random()->id, 'name' => 'Second demo branch']);
            }

            PartnerAgreementFactory::new()->active()->create(['partner_id' => $partner->id]);
            PartnerDiscountFactory::new()->create(['partner_id' => $partner->id]);
            PartnerOffer::factory()->create(['partner_id' => $partner->id, 'is_featured' => $i < 3]);
        });
    }

    /** @param  list<MembershipPlan>  $plans */
    private function members(array $plans): void
    {
        foreach (range(1, 6) as $i) {
            $customer = User::factory()->customer()->create(['email' => "member{$i}@example.test"]);
            $plan = $plans[$i % count($plans)];

            $membership = Membership::factory()->create([
                'customer_id' => $customer->id,
                'membership_plan_id' => $plan->id,
                'status' => MembershipStatus::Active,
            ]);

            MembershipStatusHistory::create(['membership_id' => $membership->id, 'from_status' => null, 'to_status' => MembershipStatus::Pending, 'reason' => 'Demo signup']);
            MembershipStatusHistory::create(['membership_id' => $membership->id, 'from_status' => MembershipStatus::Pending, 'to_status' => MembershipStatus::Active, 'reason' => 'Demo payment received']);
            MembershipRenewal::create([
                'membership_id' => $membership->id,
                'membership_plan_id' => $plan->id,
                'kind' => RenewalKind::Initial,
                'price_minor' => $plan->price_minor,
                'currency' => $plan->currency,
                'previous_expires_at' => null,
                'new_expires_at' => $membership->expires_at,
                'purchased_at' => $membership->starts_at,
            ]);

            $card = MembershipCard::factory()->active()->create(['membership_id' => $membership->id]);
            MembershipCardEvent::create(['membership_card_id' => $card->id, 'event' => CardEventType::Issued, 'to_status' => CardStatus::Pending]);
            MembershipCardEvent::create(['membership_card_id' => $card->id, 'event' => CardEventType::Activated, 'from_status' => CardStatus::Pending, 'to_status' => CardStatus::Active]);
        }
    }
}
