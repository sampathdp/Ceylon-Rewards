<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Support;

/**
 * The default page structure every new organization website receives. These are editable templates,
 * not fixed pages: administrators may change, hide, reorder or delete them (except the home page).
 * Home, Partners, Offers, Membership and How it works are built from the main-site section blocks
 * (`cr_*`) filled with the Ceylon Rewards website's own copy, so a new website looks like the main
 * site and every text, image and link stays editable. Every block passes BlockSchema.
 */
final class DefaultWebsite
{
    /**
     * @return list<array{slug: string, template: string, title: string, blocks: list<array<string, mixed>>}>
     */
    public static function pages(string $name, string $slug): array
    {
        $base = '/'.$slug;
        $register = '/register?organization='.$slug;
        $steps = [
            ['label' => 'Acquisition', 'title' => 'Get your card', 'text' => 'Acquire your 12-month membership card. Access both a physical matte black card and an instant digital pass for your mobile wallet.'],
            ['label' => 'Exploration', 'title' => 'Discover places', 'text' => 'Explore our curated partner dining rooms, boutique hotels, spas and island retreats, each with its member benefit listed up front.'],
            ['label' => 'Indulgence', 'title' => 'Present & enjoy', 'text' => 'Present your card or QR pass when requesting your bill. Your exclusive privilege is applied seamlessly without vouchers or codes.'],
        ];
        $howItWorks = self::block('cr_steps', [
            'eyebrow' => 'The Experience', 'heading' => 'Effortless, from', 'heading_accent' => 'the first visit.',
            'intro' => 'Designed to eliminate coupons, vouchers, and friction. Pure, understated luxury.',
            'items' => $steps,
        ]);
        $qr = self::block('cr_qr', [
            'eyebrow' => 'Digital Verification', 'heading' => 'A gentle scan.', 'heading_accent' => 'A world unlocked.',
            'intro' => "No paper coupons, no promotional promo codes to remember, no awkward negotiation. Your membership card is an effortless key to Sri Lanka's most sought-after privileges.",
            'items' => [
                ['title' => '1. Scan QR Pass', 'text' => 'The partner scans your physical card or digital smartphone pass.'],
                ['title' => '2. Verify Membership', 'text' => 'Our encrypted system validates your active tier instantly.'],
                ['title' => '3. Privilege Unlocked', 'text' => 'The bill reflects your exclusive member discount immediately.'],
            ],
            'result' => '15% Privilege', 'result_label' => 'Black Tier Member Verified', 'result_note' => 'The Gallery Café • Bill Applied',
        ]);
        $faqs = [
            ['question' => 'How does my membership work?', 'answer' => 'Register and submit your membership application. Once it is approved, present your card or its QR code at any participating partner to unlock the member benefit.'],
            ['question' => 'How long is my membership valid?', 'answer' => 'Your membership is valid for the length of your plan, counted from activation. The dates are shown in your account.'],
            ['question' => 'Can I use offers more than once?', 'answer' => 'Yes. Unless a partner states otherwise, offers can be enjoyed on every visit during your membership.'],
            ['question' => 'How is my membership verified?', 'answer' => 'Partners scan the QR code on your card. It confirms your membership instantly.'],
            ['question' => 'How often are partners added?', 'answer' => 'New partners join regularly. Browse the Partners page for the latest additions.'],
        ];
        $membership = fn (array $button = []) => self::block('cr_membership', [
            'eyebrow' => 'The Privileges', 'heading' => 'One card.', 'heading_accent' => 'A year of possibilities.',
            'intro' => 'Designed for those who appreciate the extraordinary. Enjoy instant privileges wherever your travels take you across Sri Lanka.',
            'note' => 'Matte Black Physical Card + Instant Apple & Google Wallet Pass',
        ] + $button);

        return [
            ['slug' => 'home', 'template' => 'home', 'title' => 'Home', 'blocks' => [
                self::block('cr_hero', [
                    'eyebrow' => 'Private Lifestyle Membership · Sri Lanka',
                    'heading' => 'Ceylon,', 'heading_accent' => 'rewarded.',
                    'intro' => "One membership card for Sri Lanka's finest restaurants, hotels, spas, and salons. Present it, enjoy exclusive privileges, repeat.",
                    'primary_cta' => ['label' => 'Get Your Card', 'href' => $register],
                    'secondary_cta' => ['label' => 'Browse Offers', 'href' => $base.'/offers'],
                    'rating' => '4.9/5', 'members' => '2,500+ Discerning Members',
                ]),
                self::block('cr_stats', []),
                self::block('cr_categories', [
                    'eyebrow' => 'Discover', 'heading' => 'Discover places', 'heading_accent' => 'worth knowing.',
                    'intro' => 'From candle-lit tables to clifftop retreats, a curated island of places that reward you for visiting.',
                ]),
                self::block('cr_partners', [
                    'eyebrow' => 'Featured partners', 'heading' => 'Member favourites,', 'heading_accent' => 'this season.',
                    'button' => ['label' => 'All partners', 'href' => $base.'/partners'],
                ]),
                self::block('cr_offers', [
                    'eyebrow' => 'Special offers', 'heading' => 'Privileges,', 'heading_accent' => 'ready when you are.',
                    'intro' => 'Live now across the partner network. Present your card and the benefit is yours.',
                    'button' => ['label' => 'All offers', 'href' => $base.'/offers'],
                ]),
                self::block('cr_experiences', [
                    'eyebrow' => 'Curated Itineraries', 'heading' => 'Experiences worth', 'heading_accent' => 'leaving home for.',
                    'intro' => 'From secluded tea bungalow terraces to candlelit ocean ramparts, explore unforgettable ways to spend your days across the island.',
                    'tag' => 'Private Access',
                    'items' => [
                        ['title' => 'Luxury dining', 'text' => 'Tasting menus & candlelit courtyards', 'link' => ['label' => 'Luxury dining', 'href' => '/categories/restaurants']],
                        ['title' => 'Boutique hotels', 'text' => 'Heritage stays with storied architecture', 'link' => ['label' => 'Boutique hotels', 'href' => '/categories/hotels']],
                        ['title' => 'Wellness & Ayurvedic', 'text' => 'Herbal rituals & quiet pavilions to reset', 'link' => ['label' => 'Wellness', 'href' => '/categories/spas']],
                        ['title' => 'Highland Escapes', 'text' => 'Tea-country trails & mountain mist', 'link' => ['label' => 'Highland escapes', 'href' => '/categories/experiences']],
                        ['title' => 'Haute Handlooms', 'text' => 'Curated island designers & silk ateliers', 'link' => ['label' => 'Haute handlooms', 'href' => '/categories/shopping']],
                        ['title' => 'Nightlife & Lounges', 'text' => 'After-dark speakeasies & jazz rooms', 'link' => ['label' => 'Nightlife', 'href' => '/categories/entertainment']],
                        ['title' => 'Coastal Escapes', 'text' => 'Private beachfront villas from coast to hills', 'link' => ['label' => 'Coastal escapes', 'href' => $base.'/partners']],
                    ],
                ]),
                $membership(['button' => ['label' => 'Get Your Card', 'href' => $base.'/membership']]),
                $howItWorks,
                $qr,
                self::block('cr_partner_cta', [
                    'eyebrow' => 'Partnership Ecosystem', 'heading' => 'Put your establishment before guests who', 'heading_accent' => 'love to discover.',
                    'intro' => "Join Sri Lanka's most prestigious network of boutique hotels, award-winning dining rooms, and premier wellness sanctuaries. Welcome discerning patrons who appreciate excellence.",
                    'button' => ['label' => 'Become a Partner', 'href' => '/become-a-partner'],
                    'note' => 'Zero listing fees • Vetted luxury standard',
                ]),
            ]],
            ['slug' => 'partners', 'template' => 'partners', 'title' => 'Partners', 'blocks' => [
                self::block('cr_page_hero', [
                    'heading' => 'Explore', 'heading_accent' => 'Places',
                    'intro' => "Browse exclusive privileges across Sri Lanka's finest partners.",
                    'crumb' => 'Partners', 'size' => 'compact',
                ]),
                self::block('cr_partner_directory', []),
            ]],
            ['slug' => 'offers', 'template' => 'offers', 'title' => 'Offers', 'blocks' => [
                self::block('cr_page_hero', [
                    'eyebrow' => 'Offers', 'heading' => 'Privileges,', 'heading_accent' => 'ready when you are.',
                    'intro' => 'Present your card or QR code and the benefit is yours.',
                    'crumb' => 'Offers', 'size' => 'large',
                ]),
                self::block('cr_offer_list', []),
            ]],
            ['slug' => 'membership', 'template' => 'membership', 'title' => 'Membership', 'blocks' => [
                self::block('cr_membership_hero', [
                    'eyebrow' => 'Private Club', 'heading' => 'Membership that pays you back in', 'heading_accent' => 'experiences.',
                    'intro' => "Twelve months of unmatched privileges at Sri Lanka's finest dining rooms, boutique hotels, Ayurvedic retreats, and island experiences.",
                    'crumb' => 'Membership',
                ]),
                self::block('cr_plans', [
                    'button' => ['label' => 'Get your membership', 'href' => $register],
                    'label' => 'Included Privileges',
                    'note' => 'Each card carries a personal QR code that partners verify instantly.',
                ]),
                $howItWorks,
                self::block('cr_faq', [
                    'eyebrow' => 'FAQ', 'heading' => 'Frequently asked', 'heading_accent' => 'inquiries.',
                    'intro' => "Everything you need to know about acquiring, using, and enjoying your {$name} membership card.",
                    'items' => $faqs,
                ]),
                $membership(),
                self::block('cr_button', [
                    'button' => ['label' => 'Become a Member', 'href' => $register],
                    'note' => 'Terms apply.',
                ]),
            ]],
            ['slug' => 'how-it-works', 'template' => 'how_it_works', 'title' => 'How it works', 'blocks' => [
                self::block('cr_page_hero', [
                    'eyebrow' => 'How it works', 'heading' => 'Three steps.', 'heading_accent' => 'No vouchers.',
                    'intro' => 'Get your card, find a partner, present your QR code. The privilege is applied at the counter.',
                    'crumb' => 'How it works', 'size' => 'large',
                ]),
                $howItWorks,
                $qr,
                self::block('cr_faq', [
                    'eyebrow' => 'Good to know', 'heading' => 'Common', 'heading_accent' => 'questions.',
                    'items' => $faqs,
                ]),
                self::block('cr_button', ['button' => ['label' => 'See membership', 'href' => $base.'/membership']]),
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
    private static function partnerCta(): array
    {
        return self::block('cta', [
            'heading' => 'Put your establishment before guests who love to discover.',
            'text' => "Join Sri Lanka's network of boutique hotels, dining rooms and wellness sanctuaries. Zero listing fees.",
            'button' => ['label' => 'Become a partner', 'href' => '/become-a-partner'], 'style' => 'primary',
        ]);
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
