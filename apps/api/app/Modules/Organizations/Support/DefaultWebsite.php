<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Support;

/**
 * The default page structure every new organization website receives. These are editable templates,
 * not fixed pages: administrators may change, hide, reorder or delete them (except the home page).
 * Copy is neutral and uses the organization's name; every block passes BlockSchema.
 */
final class DefaultWebsite
{
    /**
     * @return list<array{slug: string, template: string, title: string, blocks: list<array<string, mixed>>}>
     */
    public static function pages(string $name, string $slug): array
    {
        $base = '/'.$slug;

        return [
            ['slug' => 'home', 'template' => 'home', 'title' => 'Home', 'blocks' => [
                self::block('hero', [
                    'heading' => "Member privileges from {$name}",
                    'subheading' => "Exclusive savings and experiences across Sri Lanka for the {$name} community, powered by Ceylon Rewards.",
                    'primary_cta' => ['label' => 'Become a member', 'href' => $base.'/membership'],
                    'secondary_cta' => ['label' => 'Browse partners', 'href' => $base.'/partners'],
                    'size' => 'full', 'align' => 'left',
                ]),
                self::block('rich_text', ['heading' => "About {$name} membership", 'content' => [
                    ['type' => 'paragraph', 'text' => "{$name} members enjoy privileges at hotels, restaurants, wellness and lifestyle partners. Present your membership card to redeem."],
                ]]),
                self::block('partner_grid', ['heading' => 'Featured partners', 'mode' => 'featured', 'limit' => 6, 'show_search' => false]),
                self::block('offer_grid', ['heading' => 'Latest offers', 'mode' => 'featured', 'limit' => 3, 'show_search' => false]),
                self::block('membership_plans', ['heading' => 'Membership', 'show_eligibility' => false, 'show_register' => true]),
                self::block('cta', [
                    'heading' => 'New to the programme?', 'text' => 'See how registration, approval and your membership card work.',
                    'button' => ['label' => 'How it works', 'href' => $base.'/how-it-works'], 'style' => 'secondary',
                ]),
                self::block('contact', ['heading' => 'Contact us', 'show_email' => true, 'show_phone' => true, 'show_address' => true]),
            ]],
            ['slug' => 'partners', 'template' => 'partners', 'title' => 'Partners', 'blocks' => [
                self::block('hero', ['heading' => 'Our partners', 'subheading' => "Places where {$name} members enjoy privileges.", 'size' => 'compact', 'align' => 'left']),
                self::block('partner_grid', ['mode' => 'all', 'limit' => 24, 'show_search' => true]),
            ]],
            ['slug' => 'offers', 'template' => 'offers', 'title' => 'Offers', 'blocks' => [
                self::block('hero', ['heading' => 'Member offers', 'subheading' => 'Current offers from our partners.', 'size' => 'compact', 'align' => 'left']),
                self::block('offer_grid', ['mode' => 'all', 'limit' => 24, 'show_search' => true]),
            ]],
            ['slug' => 'membership', 'template' => 'membership', 'title' => 'Membership', 'blocks' => [
                self::block('hero', ['heading' => 'Membership', 'subheading' => "Join the {$name} membership programme.", 'size' => 'compact', 'align' => 'left']),
                self::block('rich_text', ['heading' => 'Member benefits', 'content' => [
                    ['type' => 'list', 'items' => ['Privileges at participating partners', 'A digital membership card', 'Member-only offers']],
                ]]),
                self::block('membership_plans', ['heading' => 'Plans', 'show_eligibility' => true, 'show_register' => true]),
                self::block('faq', ['heading' => 'Questions', 'items' => [
                    ['question' => 'Who can join?', 'answer' => 'Eligibility is set by the organization. The registration form shows what is required.'],
                    ['question' => 'How long does approval take?', 'answer' => 'Applications are reviewed in working hours; you are notified in your account.'],
                ]]),
            ]],
            ['slug' => 'how-it-works', 'template' => 'how_it_works', 'title' => 'How it works', 'blocks' => [
                self::block('hero', ['heading' => 'How it works', 'size' => 'compact', 'align' => 'left']),
                self::block('feature_cards', ['items' => [
                    ['title' => 'Register', 'text' => 'Create your account and submit the membership application.', 'icon' => 'users'],
                    ['title' => 'Approval', 'text' => 'Your eligibility is verified and the application is reviewed.', 'icon' => 'check'],
                    ['title' => 'Your card', 'text' => 'Receive your membership card once your membership is activated.', 'icon' => 'card'],
                    ['title' => 'Enjoy benefits', 'text' => 'Show your card at partners to enjoy member privileges.', 'icon' => 'gift'],
                    ['title' => 'Redeem offers', 'text' => 'Follow each offer\'s instructions to redeem it.', 'icon' => 'tag'],
                ]]),
            ]],
            ['slug' => 'about', 'template' => 'about', 'title' => 'About', 'blocks' => [
                self::block('hero', ['heading' => "About {$name}", 'size' => 'compact', 'align' => 'left']),
                self::block('rich_text', ['content' => [
                    ['type' => 'heading', 'text' => 'Our mission'],
                    ['type' => 'paragraph', 'text' => 'Describe the organization and its mission here.'],
                    ['type' => 'heading', 'text' => 'Our vision'],
                    ['type' => 'paragraph', 'text' => 'Describe the vision here.'],
                ]]),
                self::block('contact', ['heading' => 'Get in touch', 'show_email' => true, 'show_phone' => true, 'show_address' => true]),
            ]],
        ];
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
