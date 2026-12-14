<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Support;

/**
 * The default page structure every new organization website receives. These are editable templates,
 * not fixed pages: administrators may change, hide, reorder or delete them (except the home page).
 * Structure and copy follow the Ceylon Rewards website (hero, at a glance, discover, partners, offers,
 * experiences, membership, how it works, QR verification, partner call to action), using the
 * organization's name; every block passes BlockSchema.
 */
final class DefaultWebsite
{
    /**
     * @return list<array{slug: string, template: string, title: string, blocks: list<array<string, mixed>>}>
     */
    public static function pages(string $name, string $slug): array
    {
        $base = '/'.$slug;
        $faq = self::block('faq', ['heading' => 'Frequently asked questions', 'items' => [
            ['question' => 'How does my membership work?', 'answer' => 'Register and submit your membership application. Once it is approved, present your card or its QR code at any participating partner to unlock the member benefit.'],
            ['question' => 'How long is my membership valid?', 'answer' => 'Your membership is valid for the length of your plan, counted from activation. The dates are shown in your account.'],
            ['question' => 'Can I use offers more than once?', 'answer' => 'Yes. Unless a partner states otherwise, offers can be enjoyed on every visit during your membership.'],
            ['question' => 'How is my membership verified?', 'answer' => 'Partners scan the QR code on your card. It confirms your membership instantly.'],
            ['question' => 'How often are partners added?', 'answer' => 'New partners join regularly. Browse the Partners page for the latest additions.'],
        ]]);

        return [
            ['slug' => 'home', 'template' => 'home', 'title' => 'Home', 'blocks' => [
                self::block('hero', [
                    'heading' => self::fit("{$name}, rewarded.", 150),
                    'subheading' => "One membership card for Sri Lanka's finest restaurants, hotels, spas and salons, for the {$name} community. Present it, enjoy exclusive privileges, repeat.",
                    'primary_cta' => ['label' => 'Get your card', 'href' => $base.'/membership'],
                    'secondary_cta' => ['label' => 'Browse offers', 'href' => $base.'/offers'],
                    'size' => 'full', 'align' => 'left',
                ]),
                self::block('stats', ['heading' => 'Membership at a glance', 'items' => [
                    ['value' => '1', 'label' => 'Membership card'],
                    ['value' => '12', 'label' => 'Months of privileges'],
                    ['value' => '0', 'label' => 'Vouchers or codes'],
                ]]),
                self::block('feature_cards', [
                    'heading' => 'Discover places worth knowing.',
                    'intro' => 'From candle-lit tables to clifftop retreats, a curated island of places that reward you for visiting.',
                    'items' => [
                        ['title' => 'Restaurants', 'text' => 'Tasting menus, candlelit courtyards and favourite local tables.', 'icon' => 'star'],
                        ['title' => 'Hotels', 'text' => 'Boutique and heritage stays across the island.', 'icon' => 'building'],
                        ['title' => 'Spas & wellness', 'text' => 'Ayurvedic rituals and quiet pavilions to reset.', 'icon' => 'heart'],
                        ['title' => 'Salons', 'text' => 'Hair, beauty and grooming from trusted studios.', 'icon' => 'sparkles'],
                        ['title' => 'Cafés', 'text' => 'Coffee, tea and slow afternoons.', 'icon' => 'clock'],
                        ['title' => 'Shopping', 'text' => 'Island designers, handlooms and boutiques.', 'icon' => 'tag'],
                    ],
                ]),
                self::block('partner_grid', ['heading' => 'Member favourites, this season.', 'mode' => 'featured', 'limit' => 6, 'show_search' => false]),
                self::block('offer_grid', [
                    'heading' => 'Privileges, ready when you are.',
                    'intro' => 'Live now across the partner network. Present your card and the benefit is yours.',
                    'mode' => 'featured', 'limit' => 6, 'show_search' => false,
                ]),
                self::block('feature_cards', [
                    'heading' => 'Experiences worth leaving home for.',
                    'intro' => 'From secluded tea bungalow terraces to candlelit ocean ramparts, explore unforgettable ways to spend your days across the island.',
                    'items' => [
                        ['title' => 'Luxury dining', 'text' => 'Tasting menus & candlelit courtyards', 'icon' => 'star'],
                        ['title' => 'Boutique hotels', 'text' => 'Heritage stays with storied architecture', 'icon' => 'building'],
                        ['title' => 'Wellness & Ayurvedic', 'text' => 'Herbal rituals & quiet pavilions to reset', 'icon' => 'heart'],
                        ['title' => 'Highland escapes', 'text' => 'Tea-country trails & mountain mist', 'icon' => 'map'],
                        ['title' => 'Haute handlooms', 'text' => 'Curated island designers & silk ateliers', 'icon' => 'sparkles'],
                        ['title' => 'Coastal escapes', 'text' => 'Beachfront villas from coast to hills', 'icon' => 'award'],
                    ],
                ]),
                self::block('membership_plans', [
                    'heading' => 'One card. A year of possibilities.',
                    'intro' => 'Designed for those who appreciate the extraordinary. Enjoy instant privileges wherever your travels take you across Sri Lanka.',
                    'show_eligibility' => false, 'show_register' => true,
                ]),
                self::howItWorks(),
                self::qrExperience(),
                self::partnerCta(),
            ]],
            ['slug' => 'partners', 'template' => 'partners', 'title' => 'Partners', 'blocks' => [
                self::block('hero', ['heading' => 'Explore places', 'subheading' => "Browse exclusive privileges for {$name} members across Sri Lanka's finest partners.", 'size' => 'compact', 'align' => 'left']),
                self::block('partner_grid', ['mode' => 'all', 'limit' => 24, 'show_search' => true]),
            ]],
            ['slug' => 'offers', 'template' => 'offers', 'title' => 'Offers', 'blocks' => [
                self::block('hero', ['heading' => 'Privileges, ready when you are.', 'subheading' => 'Present your card or QR code and the benefit is yours.', 'size' => 'compact', 'align' => 'left']),
                self::block('offer_grid', ['mode' => 'all', 'limit' => 24, 'show_search' => true]),
            ]],
            ['slug' => 'membership', 'template' => 'membership', 'title' => 'Membership', 'blocks' => [
                self::block('hero', [
                    'heading' => 'Membership that pays you back in experiences.',
                    'subheading' => "Twelve months of privileges for the {$name} community at Sri Lanka's finest dining rooms, boutique hotels, Ayurvedic retreats and island experiences.",
                    'size' => 'compact', 'align' => 'left',
                ]),
                self::block('membership_plans', ['heading' => 'Choose your membership', 'show_eligibility' => true, 'show_register' => true]),
                self::howItWorks(),
                $faq,
                self::block('feature_cards', [
                    'heading' => 'One card. A year of possibilities.',
                    'intro' => 'Designed for those who appreciate the extraordinary.',
                    'items' => [
                        ['title' => 'Privileges at every partner', 'text' => 'Member benefits at restaurants, hotels, spas, salons and more.', 'icon' => 'gift'],
                        ['title' => 'A digital membership card', 'text' => 'Your card and QR pass, always in your account.', 'icon' => 'card'],
                        ['title' => 'Member-only offers', 'text' => 'Offers reserved for members, refreshed through the year.', 'icon' => 'percent'],
                    ],
                ]),
                self::block('cta', [
                    'heading' => 'Become a member', 'text' => 'Register and submit your application. Terms apply.',
                    'button' => ['label' => 'Become a member', 'href' => '/register?organization='.$slug], 'style' => 'secondary',
                ]),
            ]],
            ['slug' => 'how-it-works', 'template' => 'how_it_works', 'title' => 'How it works', 'blocks' => [
                self::block('hero', [
                    'heading' => 'Three steps. No vouchers.',
                    'subheading' => 'Get your card, find a partner, present your QR code. The privilege is applied at the counter.',
                    'size' => 'compact', 'align' => 'left',
                ]),
                self::howItWorks(),
                self::qrExperience(),
                $faq,
                self::block('cta', [
                    'heading' => 'Ready to join?', 'button' => ['label' => 'See membership', 'href' => $base.'/membership'], 'style' => 'secondary',
                ]),
            ]],
            ['slug' => 'about', 'template' => 'about', 'title' => 'About', 'blocks' => [
                self::block('hero', ['heading' => 'More than a card. A way to discover Sri Lanka.', 'size' => 'compact', 'align' => 'left']),
                self::block('rich_text', ['content' => [
                    ['type' => 'heading', 'text' => 'One card, an island of privileges.'],
                    ['type' => 'paragraph', 'text' => "{$name} membership, powered by Ceylon Rewards, unlocks exclusive benefits at carefully chosen restaurants, hotels, spas, salons, cafés and boutiques across Sri Lanka."],
                    ['type' => 'heading', 'text' => 'Because the best places deserve to be found.'],
                    ['type' => 'paragraph', 'text' => 'Great local businesses are everywhere, but easy to overlook. We connect people who love to explore with the places worth knowing, and reward both for it.'],
                    ['type' => 'heading', 'text' => 'Partners we would visit ourselves.'],
                    ['type' => 'paragraph', 'text' => 'Every partner is chosen for quality and character. Members enjoy real benefits, partners welcome guests who return.'],
                    ['type' => 'quote', 'text' => 'A Sri Lanka where every outing feels a little more rewarding.'],
                ]]),
                self::block('contact', ['heading' => 'Get in touch', 'show_email' => true, 'show_phone' => true, 'show_address' => true]),
                self::partnerCta(),
            ]],
        ];
    }

    /** @return array{id: string, type: string, props: array<string, mixed>} */
    private static function howItWorks(): array
    {
        return self::block('feature_cards', [
            'heading' => 'Effortless, from the first visit.',
            'intro' => 'Designed to eliminate coupons, vouchers and friction. Pure, understated luxury.',
            'items' => [
                ['title' => 'Get your card', 'text' => 'Register and, once approved, receive your membership card and digital QR pass.', 'icon' => 'card'],
                ['title' => 'Discover places', 'text' => 'Explore partner dining rooms, boutique hotels, spas and island retreats, each with its member benefit listed up front.', 'icon' => 'map'],
                ['title' => 'Present & enjoy', 'text' => 'Present your card or QR pass when requesting your bill. Your privilege is applied without vouchers or codes.', 'icon' => 'gift'],
            ],
        ]);
    }

    /** @return array{id: string, type: string, props: array<string, mixed>} */
    private static function qrExperience(): array
    {
        return self::block('feature_cards', [
            'heading' => 'A gentle scan. A world unlocked.',
            'intro' => 'Digital verification at every partner.',
            'items' => [
                ['title' => '1. Scan QR pass', 'text' => 'The partner scans your physical card or digital pass.', 'icon' => 'card'],
                ['title' => '2. Verify membership', 'text' => 'Our system validates your active membership instantly.', 'icon' => 'shield'],
                ['title' => '3. Privilege unlocked', 'text' => 'The bill reflects your exclusive member benefit immediately.', 'icon' => 'check'],
            ],
        ]);
    }

    /** @return array{id: string, type: string, props: array<string, mixed>} */
    private static function partnerCta(): array
    {
        return self::block('cta', [
            'heading' => 'Put your establishment before guests who love to discover.',
            'text' => "Join Sri Lanka's network of boutique hotels, dining rooms and wellness sanctuaries. Zero listing fees.",
            'button' => ['label' => 'Become a partner', 'href' => '/become-a-partner'], 'style' => 'primary',
        ]);
    }

    private static function fit(string $text, int $max): string
    {
        return mb_strlen($text) <= $max ? $text : rtrim(mb_substr($text, 0, $max - 1)).'…';
    }

    /** @return list<array{label: string, page: string, placement: string}> */
    public static function navigation(): array
    {
        $header = [['Home', 'home'], ['Partners', 'partners'], ['Offers', 'offers'], ['Membership', 'membership'], ['How it works', 'how-it-works'], ['About', 'about']];
        $items = [];
        foreach ($header as [$label, $page]) {
            $items[] = ['label' => $label, 'page' => $page, 'placement' => 'header'];
        }
        $items[] = ['label' => 'About', 'page' => 'about', 'placement' => 'footer'];
        $items[] = ['label' => 'Membership', 'page' => 'membership', 'placement' => 'footer'];

        return $items;
    }

    /**
     * @param  array<string, mixed>  $props
     * @return array{id: string, type: string, props: array<string, mixed>}
     */
    private static function block(string $type, array $props): array
    {
        return ['id' => strtolower(substr(bin2hex(random_bytes(6)), 0, 12)), 'type' => $type, 'props' => $props];
    }
}
