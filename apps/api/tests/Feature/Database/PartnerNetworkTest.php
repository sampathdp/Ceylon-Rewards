<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Modules\Agreements\Actions\ExpireDueAgreements;
use App\Modules\Agreements\Enums\AgreementStatus;
use App\Modules\Agreements\Models\PartnerAgreement;
use App\Modules\Agreements\Models\PartnerAgreementEvent;
use App\Modules\Discounts\Enums\DiscountType;
use App\Modules\Discounts\Models\DiscountRule;
use App\Modules\Discounts\Models\PartnerDiscount;
use App\Modules\Media\Models\MediaFile;
use App\Modules\Offers\Actions\ExpireOffers;
use App\Modules\Offers\Models\OfferMedia;
use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Offers\Models\SpecialOffer;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerCategory;
use App\Modules\Partners\Models\PartnerLocation;
use App\Modules\Partners\Models\PartnerSocialLink;
use App\Shared\Enums\LifecycleStatus;
use App\Shared\Enums\SocialPlatform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\Concerns\AssertsDatabaseRules;
use Tests\TestCase;

class PartnerNetworkTest extends TestCase
{
    use AssertsDatabaseRules;
    use RefreshDatabase;

    public function test_partner_has_many_locations_but_one_primary(): void
    {
        $partner = Partner::factory()->create();
        PartnerLocation::factory()->primary()->create(['partner_id' => $partner->id]);
        PartnerLocation::factory()->count(3)->create(['partner_id' => $partner->id]);

        $this->assertCount(4, $partner->locations);
        $this->assertDatabaseRejects(fn () => PartnerLocation::factory()->primary()->create(['partner_id' => $partner->id]), 'second primary location');

        // Another partner is unaffected.
        PartnerLocation::factory()->primary()->create();
        $this->assertTrue(true);
    }

    public function test_partner_has_many_categories_with_one_primary_and_names_are_not_duplicated(): void
    {
        $partner = Partner::factory()->create();
        [$a, $b, $c] = PartnerCategory::factory()->count(3)->create()->all();

        $partner->categories()->attach($a->id, ['is_primary' => true]);
        $partner->categories()->attach($b->id, ['is_primary' => false]);
        $this->assertCount(2, $partner->categories);
        $this->assertSame($a->id, $partner->categories()->wherePivot('is_primary', true)->first()->id);

        $this->assertDatabaseRejects(fn () => $partner->categories()->attach($c->id, ['is_primary' => true]), 'second primary category');
        $this->assertDatabaseRejects(fn () => $partner->categories()->attach($a->id), 'same category twice');
        $this->assertDatabaseRejects(fn () => $a->delete(), 'category in use');
        $this->assertCount(1, $a->partners);

        foreach (['category', 'category_name', 'location', 'district', 'discount', 'phone', 'email'] as $copied) {
            $this->assertFalse(Schema::hasColumn('partners', $copied), "partners must not store {$copied}");
        }
    }

    public function test_slugs_are_unique_and_stay_reserved_after_soft_delete(): void
    {
        $partner = Partner::factory()->create(['slug' => 'demo-slug']);
        $this->assertDatabaseRejects(fn () => Partner::factory()->create(['slug' => 'demo-slug']), 'duplicate slug');

        $partner->delete();
        $this->assertSoftDeleted($partner);
        $this->assertDatabaseRejects(fn () => Partner::factory()->create(['slug' => 'demo-slug']), 'slug of a soft-deleted partner');

        $partner->restore();
        $this->assertNull($partner->fresh()->deleted_at);
    }

    public function test_partner_with_history_cannot_be_hard_deleted_but_pure_children_follow_the_partner(): void
    {
        $withLocation = Partner::factory()->create();
        PartnerLocation::factory()->create(['partner_id' => $withLocation->id]);
        $this->assertDatabaseRejects(fn () => $withLocation->forceDelete(), 'partner with locations');

        $withOffer = Partner::factory()->create();
        PartnerOffer::factory()->create(['partner_id' => $withOffer->id]);
        $this->assertDatabaseRejects(fn () => $withOffer->forceDelete(), 'partner with offers');

        $withAgreement = Partner::factory()->create();
        PartnerAgreement::factory()->create(['partner_id' => $withAgreement->id]);
        $this->assertDatabaseRejects(fn () => $withAgreement->forceDelete(), 'partner with an agreement');

        $lonely = Partner::factory()->create();
        $lonely->contacts()->create(['name' => 'Demo Contact']);
        $lonely->socialLinks()->create(['platform' => SocialPlatform::Instagram, 'url' => 'https://example.test/x']);
        $lonely->forceDelete();
        $this->assertDatabaseMissing('partner_contacts', ['partner_id' => $lonely->id]);
        $this->assertDatabaseMissing('partner_social_links', ['partner_id' => $lonely->id]);
    }

    public function test_social_links_are_unique_per_platform_and_platform_is_constrained(): void
    {
        $partner = Partner::factory()->create();
        $partner->socialLinks()->create(['platform' => SocialPlatform::Facebook, 'url' => 'https://example.test/fb']);

        $this->assertDatabaseRejects(fn () => $partner->socialLinks()->create(['platform' => SocialPlatform::Facebook, 'url' => 'https://example.test/fb2']));
        $this->assertDatabaseRejects(fn () => DB::table('partner_social_links')->insert(['partner_id' => $partner->id, 'platform' => 'myspace', 'url' => 'https://example.test']));
        $this->assertInstanceOf(PartnerSocialLink::class, $partner->socialLinks->first());
    }

    public function test_location_hours_and_coordinates_are_validated(): void
    {
        $location = PartnerLocation::factory()->create();
        $location->hours()->create(['weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '13:00']);
        $location->hours()->create(['weekday' => 1, 'opens_at' => '15:00', 'closes_at' => '22:00']); // split day

        $this->assertCount(2, $location->hours);
        $this->assertDatabaseRejects(fn () => $location->hours()->create(['weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '10:00']), 'duplicate slot');
        $this->assertDatabaseRejects(fn () => $location->hours()->create(['weekday' => 8, 'opens_at' => '09:00', 'closes_at' => '10:00']), 'weekday 8');
        $this->assertDatabaseRejects(fn () => PartnerLocation::factory()->create(['latitude' => 91]), 'latitude');
    }

    public function test_gallery_is_ordered_and_protects_media_in_use(): void
    {
        $partner = Partner::factory()->create();
        [$first, $second] = MediaFile::factory()->count(2)->create()->all();
        $partner->gallery()->attach([$second->id => ['sort_order' => 2], $first->id => ['sort_order' => 1]]);

        $this->assertSame([$first->id, $second->id], $partner->gallery()->orderByPivot('sort_order')->pluck('media_files.id')->all());
        $this->assertDatabaseRejects(fn () => $first->delete(), 'media in a gallery');
    }

    public function test_discount_types_carry_exactly_the_fields_they_need(): void
    {
        $partner = Partner::factory()->create();

        $percentage = PartnerDiscount::factory()->create(['partner_id' => $partner->id]);
        $fixed = PartnerDiscount::factory()->fixedAmount(25_000)->create(['partner_id' => $partner->id]);
        $custom = PartnerDiscount::factory()->customBenefit()->create(['partner_id' => $partner->id]);

        $this->assertSame(DiscountType::Percentage, $percentage->type);
        $this->assertSame(25_000, $fixed->fixed_amount_minor);
        $this->assertSame('LKR', $fixed->currency);
        $this->assertNotNull($custom->benefit_description);
        $this->assertCount(3, $partner->discounts);

        $this->assertDatabaseRejects(fn () => PartnerDiscount::factory()->create(['partner_id' => $partner->id, 'percent_value' => 0]), '0%');
        $this->assertDatabaseRejects(fn () => PartnerDiscount::factory()->create(['partner_id' => $partner->id, 'percent_value' => 100.01]), '>100%');
        $this->assertDatabaseRejects(fn () => PartnerDiscount::factory()->create(['partner_id' => $partner->id, 'percent_value' => null]), 'percentage without value');
        $this->assertDatabaseRejects(fn () => PartnerDiscount::factory()->fixedAmount()->create(['partner_id' => $partner->id, 'currency' => null]), 'fixed without currency');
        $this->assertDatabaseRejects(fn () => PartnerDiscount::factory()->fixedAmount()->create(['partner_id' => $partner->id, 'percent_value' => 10]), 'fixed with a percent too');
        $this->assertDatabaseRejects(fn () => PartnerDiscount::factory()->customBenefit('')->create(['partner_id' => $partner->id, 'benefit_description' => null]), 'custom without text');
        $this->assertDatabaseRejects(fn () => PartnerDiscount::factory()->create(['partner_id' => $partner->id, 'starts_at' => now(), 'ends_at' => now()->subDay()]), 'window');
    }

    public function test_discount_rules_are_typed_and_follow_their_discount(): void
    {
        $discount = PartnerDiscount::factory()->create();
        $discount->rules()->create(['kind' => 'min_spend', 'amount_minor' => 500_000]);
        $discount->rules()->create(['kind' => 'weekday', 'weekday' => 3]);
        $discount->rules()->create(['kind' => 'note', 'note' => 'Not valid on public holidays']);

        $this->assertCount(3, $discount->rules);
        $this->assertDatabaseRejects(fn () => $discount->rules()->create(['kind' => 'min_spend']), 'min_spend without amount');
        $this->assertDatabaseRejects(fn () => $discount->rules()->create(['kind' => 'weekday', 'weekday' => 9]), 'weekday');
        $this->assertDatabaseRejects(fn () => DB::table('discount_rules')->insert(['partner_discount_id' => $discount->id, 'kind' => 'bogus', 'note' => 'x']), 'unknown kind');

        $discount->delete();
        $this->assertSame(0, DiscountRule::query()->count());
    }

    public function test_offers_expose_only_what_is_currently_active(): void
    {
        $partner = Partner::factory()->active()->create();
        $live = PartnerOffer::factory()->create(['partner_id' => $partner->id]);
        PartnerOffer::factory()->lapsed()->create(['partner_id' => $partner->id]);      // status active, window closed
        PartnerOffer::factory()->draft()->create(['partner_id' => $partner->id]);
        PartnerOffer::factory()->create(['partner_id' => $partner->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addWeek()]); // future

        $this->assertSame([$live->id], PartnerOffer::query()->active()->pluck('id')->all());
    }

    public function test_expiry_job_makes_stored_status_truthful_and_is_idempotent(): void
    {
        $lapsedOffer = PartnerOffer::factory()->lapsed()->create();
        $liveOffer = PartnerOffer::factory()->create();
        $lapsedCampaign = SpecialOffer::factory()->create(['starts_at' => now()->subMonth(), 'ends_at' => now()->subMinute()]);
        $openEnded = PartnerOffer::factory()->create(['ends_at' => null]);

        $this->assertSame(2, app(ExpireOffers::class)());
        $this->assertSame(0, app(ExpireOffers::class)());

        $this->assertSame(LifecycleStatus::Expired, $lapsedOffer->fresh()->status);
        $this->assertSame(LifecycleStatus::Expired, $lapsedCampaign->fresh()->status);
        $this->assertSame(LifecycleStatus::Active, $liveOffer->fresh()->status);
        $this->assertSame(LifecycleStatus::Active, $openEnded->fresh()->status);
    }

    public function test_offer_constraints_and_media_ownership(): void
    {
        $offer = PartnerOffer::factory()->create();
        $campaign = SpecialOffer::factory()->create();
        $file = MediaFile::factory()->create();

        $this->assertDatabaseRejects(fn () => PartnerOffer::factory()->create(['starts_at' => now(), 'ends_at' => now()->subDay()]), 'window');
        $this->assertDatabaseRejects(fn () => PartnerOffer::factory()->create(['cta_label' => 'Go', 'cta_url' => null]), 'CTA label without url');
        $this->assertDatabaseRejects(fn () => SpecialOffer::factory()->create(['slug' => $campaign->slug]), 'campaign slug');

        OfferMedia::create(['partner_offer_id' => $offer->id, 'media_file_id' => $file->id, 'role' => 'cover']);
        OfferMedia::create(['special_offer_id' => $campaign->id, 'media_file_id' => $file->id, 'role' => 'gallery']);
        $this->assertCount(1, $offer->media);
        $this->assertCount(1, $campaign->media);

        $this->assertDatabaseRejects(fn () => OfferMedia::create(['partner_offer_id' => $offer->id, 'special_offer_id' => $campaign->id, 'media_file_id' => $file->id]), 'two owners');
        $this->assertDatabaseRejects(fn () => OfferMedia::create(['media_file_id' => $file->id]), 'no owner');
        $this->assertDatabaseRejects(fn () => OfferMedia::create(['partner_offer_id' => $offer->id, 'media_file_id' => $file->id]), 'same file twice');
        $this->assertDatabaseRejects(fn () => $file->delete(), 'media in use');

        $offer->delete();
        $this->assertSame(0, OfferMedia::query()->where('partner_offer_id', $offer->id)->count());
        $this->assertSame(1, OfferMedia::query()->where('special_offer_id', $campaign->id)->count());
    }

    public function test_campaign_participants_link_partners(): void
    {
        $campaign = SpecialOffer::factory()->create();
        $partners = Partner::factory()->count(2)->create();
        $campaign->partners()->attach($partners->pluck('id'));

        $this->assertCount(2, $campaign->partners);
        $this->assertDatabaseRejects(fn () => $partners[0]->forceDelete(), 'partner in a campaign');
    }

    public function test_only_one_active_agreement_per_partner_and_history_is_kept(): void
    {
        $partner = Partner::factory()->create();
        $first = PartnerAgreement::factory()->active()->create(['partner_id' => $partner->id]);

        $this->assertDatabaseRejects(fn () => PartnerAgreement::factory()->active()->create(['partner_id' => $partner->id]), 'second active agreement');
        PartnerAgreement::factory()->create(['partner_id' => $partner->id]); // drafts are fine
        $this->assertDatabaseRejects(fn () => PartnerAgreement::factory()->create(['reference' => $first->reference]), 'reference');
        $this->assertDatabaseRejects(fn () => PartnerAgreement::factory()->create(['partner_id' => $partner->id, 'status' => AgreementStatus::Terminated, 'terminated_at' => null]), 'terminated without a date');
        $this->assertDatabaseRejects(fn () => PartnerAgreement::factory()->create(['starts_at' => now(), 'ends_at' => now()->subDay()]), 'window');

        PartnerAgreementEvent::create(['partner_agreement_id' => $first->id, 'event' => 'activated', 'from_status' => 'draft', 'to_status' => 'active']);
        $this->assertCount(1, $first->events);
        $this->assertDatabaseRejects(fn () => $first->delete(), 'agreement with events');
        $this->assertThrows(fn () => $first->events->first()->update(['note' => 'x']), LogicException::class);
    }

    public function test_agreement_expiry_writes_an_event_and_frees_the_active_slot(): void
    {
        $partner = Partner::factory()->create();
        $lapsed = PartnerAgreement::factory()->lapsed()->create(['partner_id' => $partner->id]);

        $this->assertSame(1, app(ExpireDueAgreements::class)());
        $this->assertSame(0, app(ExpireDueAgreements::class)());

        $this->assertSame(AgreementStatus::Expired, $lapsed->fresh()->status);
        $this->assertSame('expired', $lapsed->events()->first()->event->value);
        $this->assertNull($lapsed->events()->first()->actor_user_id);

        PartnerAgreement::factory()->active()->create(['partner_id' => $partner->id]); // renewal is now possible
        $this->assertTrue(true);
    }
}
