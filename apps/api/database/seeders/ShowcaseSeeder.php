<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Discounts\Enums\DiscountType;
use App\Modules\Discounts\Models\PartnerDiscount;
use App\Modules\Geography\Models\District;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Models\MembershipPlanBenefit;
use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerCategory;
use App\Modules\Partners\Models\PartnerLocation;
use App\Modules\Partners\Models\PartnerLocationHour;
use App\Shared\Enums\LifecycleStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Fictional content so a local or staging website looks like the finished product:
 * the illustrative categories, partners, offers and plan the marketing site was
 * designed with. NOTHING here is a real Ceylon Rewards partner, offer or price;
 * production content is entered through the admin. Idempotent (keyed by slug/code)
 * and refuses to run in production.
 */
class ShowcaseSeeder extends Seeder
{
    /** @var list<array{0: string, 1: string, 2: string}> slug, name, description */
    private const CATEGORIES = [
        ['restaurants', 'Restaurants', "Tables worth booking, from Colombo's dining rooms to Galle's fort-side kitchens."],
        ['hotels', 'Hotels', 'Boutique stays and heritage hotels with privileges reserved for members.'],
        ['spas', 'Spas', 'Ayurvedic rituals and quiet retreats to reset.'],
        ['salons', 'Salons', "Hair, beauty and grooming from the island's most trusted names."],
        ['cafes', 'Cafés', 'Specialty coffee and pastry counters worth the detour.'],
        ['shopping', 'Shopping', 'Fashion, jewellery and home pieces from leading boutiques.'],
        ['experiences', 'Experiences', 'Weekend escapes, adventures and journeys across the island.'],
        ['entertainment', 'Entertainment', 'Lounges, live music and nights out.'],
    ];

    /**
     * slug, name, category, city, district name, discount %, offer title, offer text, hours, featured, description
     *
     * @var list<array{string, string, string, string, string, int, string, string, string, bool, string}>
     */
    private const PARTNERS = [
        ['the-gallery-cafe', 'The Gallery Café', 'restaurants', 'Colombo 03', 'Colombo', 15, '15% off dining', 'Enjoy 15% off your à la carte bill with your Ceylon Rewards membership.', '11:00-22:30', true, "An intimate dining experience in a converted architect's studio, known for slow-cooked island flavours."],
        ['galle-face-terrace', 'Galle Face Terrace', 'hotels', 'Colombo 01', 'Colombo', 15, '15% off selected dining', 'Enjoy selected dining experiences with your Ceylon Rewards membership.', '24h', true, 'Seafront heritage hotel with sunset terraces and a century of hospitality.'],
        ['lotus-ayurveda-spa', 'Lotus Ayurveda Spa', 'spas', 'Galle Fort', 'Galle', 10, '10% off treatments', 'Take 10% off signature therapies and rituals, any day of the week.', '09:00-20:00', true, 'Traditional Ayurvedic therapies in a quiet courtyard inside the fort walls.'],
        ['maison-ivory-salon', 'Maison Ivory Salon', 'salons', 'Colombo 07', 'Colombo', 10, '10% off services', 'Enjoy 10% off hair and beauty services.', '09:30-19:30', true, 'A private salon for colour, cuts and bridal styling by award-winning stylists.'],
        ['cinnamon-co-roasters', 'Cinnamon & Co. Roasters', 'cafes', 'Kandy', 'Kandy', 10, '10% off every order', 'Enjoy 10% off coffee, pastries and retail beans.', '07:30-19:00', false, 'Single-origin Ceylon coffee roasted in small batches, with a pastry counter to match.'],
        ['atelier-serendib', 'Atelier Serendib', 'shopping', 'Colombo 07', 'Colombo', 10, '10% off in store', 'Enjoy 10% off regular-priced items.', '10:00-20:00', true, 'Contemporary Sri Lankan fashion and handloom pieces from independent designers.'],
        ['tides-beach-resort', 'Tides Beach Resort', 'hotels', 'Bentota', 'Galle', 20, '20% off weekend stays', 'Enjoy 20% off weekend stays, subject to availability.', '24h', true, 'Barefoot luxury on the southern coast, with villas that open straight onto the sand.'],
        ['ember-grill-house', 'Ember Grill House', 'restaurants', 'Galle', 'Galle', 12, '12% off dinner', 'Enjoy 12% off dinner service, Sunday to Thursday.', '17:30-23:00', false, 'Wood-fired seafood and grills served beside the old Dutch ramparts.'],
        ['still-water-wellness', 'Still Water Wellness', 'spas', 'Colombo 05', 'Colombo', 15, '15% off massage', 'Enjoy 15% off 60 and 90-minute massages.', '10:00-21:00', false, 'Massage, facials and hydrotherapy in a calm urban sanctuary.'],
        ['highland-escapes', 'Highland Escapes', 'experiences', 'Nuwara Eliya', 'Nuwara Eliya', 10, '10% off guided trips', 'Enjoy 10% off guided experiences and weekend packages.', '08:00-18:00', true, 'Guided tea-country trails, tastings and weekend retreats in the hills.'],
        ['velvet-room-lounge', 'Velvet Room Lounge', 'entertainment', 'Colombo 02', 'Colombo', 10, '10% off food & drinks', 'Enjoy 10% off your bill, Monday to Thursday.', '17:00-23:59', false, 'Craft cocktails and live sets in a low-lit rooftop lounge.'],
        ['maple-thread-boutique', 'Maple & Thread Boutique', 'shopping', 'Kandy', 'Kandy', 8, '8% off purchases', 'Enjoy 8% off selected homeware and gifts.', '09:30-18:30', false, 'Curated homeware, linens and gifts from artisans across the island.'],
        ['sapphire-bay-hotel', 'Sapphire Bay Hotel', 'hotels', 'Mirissa', 'Matara', 15, '15% off room rates', 'Enjoy 15% off best available room rates.', '24h', false, 'A boutique clifftop hotel with an infinity pool above the bay.'],
        ['saffron-table', 'Saffron Table', 'restaurants', 'Colombo 06', 'Colombo', 15, '15% off tasting menu', "Enjoy 15% off the chef's tasting menu.", '18:00-23:00', false, 'Modern Sri Lankan tasting menus built on heirloom spices.'],
        ['the-barista-yard', 'The Barista Yard', 'cafes', 'Galle', 'Galle', 10, '10% off brunch', 'Enjoy 10% off brunch and beverages.', '08:00-18:00', false, 'A sunlit courtyard café serving brunch and cold brew.'],
        ['palm-shore-escapes', 'Palm Shore Escapes', 'experiences', 'Trincomalee', 'Trincomalee', 12, '12% off day trips', 'Enjoy 12% off day trips and sailing experiences.', '07:00-17:00', false, 'Snorkelling, sunset sails and coastal day trips on the east coast.'],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('ShowcaseSeeder must never run in production.');
        }

        $this->call(ReferenceDataSeeder::class);

        DB::transaction(function (): void {
            $this->categories();
            $this->partners();
            $this->plans();
        });
    }

    private function categories(): void
    {
        foreach (self::CATEGORIES as $i => [$slug, $name, $description]) {
            PartnerCategory::query()->updateOrCreate(['slug' => $slug], ['name' => $name, 'description' => $description, 'sort_order' => $i, 'is_active' => true]);
        }
    }

    private function partners(): void
    {
        foreach (self::PARTNERS as $i => [$slug, $name, $category, $city, $districtName, $percent, $offerTitle, $offerText, $hours, $featured, $description]) {
            if (Partner::withTrashed()->where('slug', $slug)->exists()) {
                continue;
            }

            $partner = new Partner(['slug' => $slug, 'business_name' => $name, 'description' => $description, 'is_featured' => $featured]);
            $partner->forceFill(['status' => PartnerStatus::Active, 'published_at' => now()->subWeeks(2)])->save();
            $partner->categories()->attach(PartnerCategory::query()->where('slug', $category)->value('id'), ['is_primary' => true]);

            $location = new PartnerLocation([
                'partner_id' => $partner->id,
                'name' => 'Main',
                'city' => $city,
                'district_id' => District::query()->where('name', $districtName)->value('id') ?? District::query()->value('id'),
                'is_primary' => true,
            ]);
            $location->forceFill(['status' => 'active'])->save();
            $this->hours($location, $hours);

            $discount = new PartnerDiscount([
                'partner_id' => $partner->id,
                'title' => $offerTitle,
                'description' => $offerText,
                'type' => DiscountType::Percentage,
                'percent_value' => $percent,
                'starts_at' => now()->subWeek(),
            ]);
            $discount->forceFill(['status' => LifecycleStatus::Active])->save();

            $offer = new PartnerOffer([
                'partner_id' => $partner->id,
                'partner_discount_id' => $discount->id,
                'title' => $offerTitle,
                'summary' => $offerText,
                'starts_at' => now()->subWeek(),
                'ends_at' => now()->addMonths(6),
                'is_featured' => $featured,
                'display_order' => $i,
            ]);
            $offer->forceFill(['status' => LifecycleStatus::Active])->save();
        }
    }

    private function hours(PartnerLocation $location, string $hours): void
    {
        [$open, $close] = $hours === '24h' ? ['00:00', '23:59'] : explode('-', $hours);

        foreach (range(1, 7) as $weekday) {
            PartnerLocationHour::create(['partner_location_id' => $location->id, 'weekday' => $weekday, 'opens_at' => $open.':00', 'closes_at' => $close.':00']);
        }
    }

    private function plans(): void
    {
        // Durations are plain data, not code: any whole number of months works. Prices are illustrative.
        $plans = [
            ['showcase-6-month', '6 Month Membership', 6, 300_000, 0],
            ['showcase-annual', '1 Year Membership', 12, 500_000, 1],
        ];

        foreach ($plans as [$code, $name, $months, $price, $order]) {
            $plan = MembershipPlan::query()->updateOrCreate(['code' => $code], [
                'name' => $name,
                'description' => "{$months} months of member privileges across the partner network. Illustrative price.",
                'duration_months' => $months,
                'price_minor' => $price,
                'currency' => 'LKR',
                'is_active' => true,
                'sort_order' => $order,
            ]);

            if ($plan->benefits()->doesntExist()) {
                foreach (['Member privileges at every partner', "Valid for {$months} months from activation", 'Digital card with a personal QR code', 'New partners and offers added regularly'] as $i => $body) {
                    MembershipPlanBenefit::create(['membership_plan_id' => $plan->id, 'body' => $body, 'sort_order' => $i]);
                }
            }
        }
    }
}
