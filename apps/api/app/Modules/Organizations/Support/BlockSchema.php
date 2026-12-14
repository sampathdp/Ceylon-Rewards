<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Support;

use App\Modules\Organizations\Models\Organization;
use Illuminate\Validation\ValidationException;

/**
 * Server-side schema of website page blocks (docs/ORGANIZATION_WEBSITE_FEATURE_SPECIFICATION.md §3).
 *
 * A block is `{id, type, props}`. Every prop has a type, a limit and, where relevant, an allow-list;
 * unknown types and props are rejected. Text is stored as plain text (never HTML) and rendered as text
 * by the web engine. Media props hold organization_media public ids that must belong to the page's own
 * organization. New block types are added to SPEC and to the web engine's renderer.
 */
final class BlockSchema
{
    public const MAX_BLOCKS = 40;

    public const ICONS = [
        'star', 'gift', 'card', 'shield', 'check', 'sparkles', 'users', 'map', 'tag',
        'phone', 'mail', 'heart', 'clock', 'award', 'building', 'percent',
    ];

    /**
     * Field specs: `text:<max>`, `enum:<a|b>`, `bool`, `int:<min>:<max>`, `media`, `link`, `nodes`,
     * `list:<min>:<max>` (with `of`). A leading `!` marks a required field.
     *
     * @var array<string, array<string, string|array{0: string, of: array<string, string>}>>
     */
    private const SPEC = [
        'hero' => [
            'heading' => '!text:150', 'subheading' => 'text:400', 'image' => 'media',
            'primary_cta' => 'link', 'secondary_cta' => 'link',
            'size' => 'enum:full|compact', 'align' => 'enum:left|center',
        ],
        'rich_text' => ['heading' => 'text:150', 'content' => '!nodes'],
        'image' => ['image' => '!media', 'caption' => 'text:200', 'width' => 'enum:contained|full'],
        'image_text' => [
            'heading' => 'text:150', 'text' => 'text:3000', 'image' => '!media',
            'image_side' => 'enum:left|right', 'cta' => 'link',
        ],
        'feature_cards' => [
            'heading' => 'text:150', 'intro' => 'text:500',
            'items' => ['!list:1:12', 'of' => ['title' => '!text:80', 'text' => 'text:400', 'icon' => 'icon']],
        ],
        'partner_grid' => [
            'heading' => 'text:150', 'intro' => 'text:500', 'mode' => 'enum:featured|all',
            'limit' => 'int:1:24', 'show_search' => 'bool',
        ],
        'offer_grid' => [
            'heading' => 'text:150', 'intro' => 'text:500', 'mode' => 'enum:featured|all',
            'limit' => 'int:1:24', 'show_search' => 'bool',
        ],
        'membership_plans' => [
            'heading' => 'text:150', 'intro' => 'text:500', 'show_eligibility' => 'bool', 'show_register' => 'bool',
        ],
        'cta' => [
            'heading' => '!text:150', 'text' => 'text:500', 'button' => '!link',
            'style' => 'enum:primary|secondary|outline',
        ],
        'stats' => [
            'heading' => 'text:150',
            'items' => ['!list:1:6', 'of' => ['value' => '!text:20', 'label' => '!text:60']],
        ],
        'testimonials' => [
            'heading' => 'text:150',
            'items' => ['!list:1:9', 'of' => ['quote' => '!text:600', 'name' => '!text:80', 'role' => 'text:80']],
        ],
        'contact' => [
            'heading' => 'text:150', 'text' => 'text:500',
            'show_email' => 'bool', 'show_phone' => 'bool', 'show_address' => 'bool',
        ],
        'faq' => [
            'heading' => 'text:150',
            'items' => ['!list:1:30', 'of' => ['question' => '!text:200', 'answer' => '!text:1500']],
        ],
        'spacer' => ['size' => 'enum:sm|md|lg'],

        // The Ceylon Rewards website's own sections. Every prop is optional: the web engine shows the
        // main site's text or photograph for anything left out.
        'cr_hero' => self::COPY + [
            'primary_cta' => 'link', 'secondary_cta' => 'link', 'rating' => 'text:20', 'members' => 'text:80',
            'slides' => ['list:1:8', 'of' => [
                'image' => '!media', 'label' => 'text:40', 'title' => 'text:100', 'region' => 'text:60', 'highlight' => 'text:100',
            ]],
        ],
        'cr_stats' => ['items' => ['list:1:4', 'of' => ['value' => '!text:20', 'label' => '!text:60']]],
        'cr_categories' => self::COPY,
        'cr_partners' => self::COPY + ['button' => 'link'],
        'cr_offers' => self::COPY + ['button' => 'link'],
        'cr_experiences' => self::COPY + [
            'tag' => 'text:40',
            'items' => ['list:1:12', 'of' => ['title' => '!text:80', 'text' => 'text:200', 'image' => 'media', 'link' => 'link']],
        ],
        'cr_membership' => self::COPY + ['note' => 'text:150', 'button' => 'link'],
        'cr_steps' => self::COPY + [
            'items' => ['list:1:6', 'of' => ['label' => 'text:40', 'title' => '!text:80', 'text' => 'text:400']],
        ],
        'cr_qr' => self::COPY + [
            'items' => ['list:1:3', 'of' => ['title' => '!text:80', 'text' => 'text:200']],
            'result' => 'text:40', 'result_label' => 'text:60', 'result_note' => 'text:80',
        ],
        'cr_partner_cta' => self::COPY + ['button' => 'link', 'note' => 'text:120', 'image' => 'media'],
        'cr_page_hero' => self::COPY + ['crumb' => 'text:40', 'size' => 'enum:compact|large'],
        'cr_partner_directory' => [],
        'cr_offer_list' => [],
        'cr_membership_hero' => self::COPY + ['crumb' => 'text:40'],
        'cr_plans' => ['button' => 'link', 'label' => 'text:60', 'note' => 'text:200'],
        'cr_faq' => self::COPY + [
            'items' => ['list:1:30', 'of' => ['question' => '!text:200', 'answer' => '!text:1500']],
        ],
        'cr_button' => ['button' => '!link', 'note' => 'text:300'],
    ];

    /** Editable copy of a main-site section block. */
    private const COPY = [
        'eyebrow' => 'text:60', 'heading' => 'text:150', 'heading_accent' => 'text:150', 'intro' => 'text:500',
    ];

    /** @var array<string, list<string>> */
    private array $errors = [];

    /** @var list<string> */
    private array $media = [];

    /** @return list<string> */
    public static function types(): array
    {
        return array_keys(self::SPEC);
    }

    /**
     * Validates and normalizes blocks for an organization page.
     *
     * @return list<array{id: string, type: string, props: array<string, mixed>}>
     *
     * @throws ValidationException
     */
    public function validate(mixed $blocks, Organization $organization, string $attribute = 'blocks'): array
    {
        $this->errors = [];
        $this->media = [];
        if (! is_array($blocks) || ! array_is_list($blocks)) {
            throw ValidationException::withMessages([$attribute => 'Blocks must be a list.']);
        }
        if (count($blocks) > self::MAX_BLOCKS) {
            throw ValidationException::withMessages([$attribute => 'A page can hold at most '.self::MAX_BLOCKS.' blocks.']);
        }

        $clean = [];
        $ids = [];
        foreach ($blocks as $i => $block) {
            $path = "{$attribute}.{$i}";
            if (! is_array($block) || array_diff(array_keys($block), ['id', 'type', 'props']) !== []) {
                $this->fail($path, 'Each block needs only an id, a type and props.');

                continue;
            }
            $id = $block['id'] ?? null;
            $type = $block['type'] ?? null;
            if (! is_string($id) || ! preg_match('/^[a-z0-9-]{6,40}$/', $id) || isset($ids[$id])) {
                $this->fail("{$path}.id", 'Each block needs a unique id.');

                continue;
            }
            $ids[$id] = true;
            if (! is_string($type) || ! isset(self::SPEC[$type])) {
                $this->fail("{$path}.type", 'Unknown block type.');

                continue;
            }
            $props = $block['props'] ?? [];
            if (! is_array($props) || ($props !== [] && array_is_list($props))) {
                $this->fail("{$path}.props", 'Block settings are invalid.');

                continue;
            }
            $clean[] = ['id' => $id, 'type' => $type, 'props' => $this->object($props, self::SPEC[$type], "{$path}.props")];
        }

        if ($this->media !== []) {
            $known = $organization->media()->whereIn('public_id', array_unique($this->media))->pluck('public_id')->all();
            if (array_diff(array_unique($this->media), $known) !== []) {
                $this->fail($attribute, 'An image is not in this organization\'s media library.');
            }
        }
        if ($this->errors !== []) {
            throw ValidationException::withMessages($this->errors);
        }

        return $clean;
    }

    /**
     * Media public ids referenced by already-validated blocks.
     *
     * @param  list<array<string, mixed>>|null  $blocks
     * @return list<string>
     */
    public static function mediaIds(?array $blocks): array
    {
        $ids = [];
        $blocks ??= [];
        array_walk_recursive($blocks, static function ($value, $key) use (&$ids): void {
            if ($key === 'image' && is_string($value)) {
                $ids[] = $value;
            }
        });

        return array_values(array_unique($ids));
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $spec
     * @return array<string, mixed>
     */
    private function object(array $input, array $spec, string $path): array
    {
        foreach (array_diff(array_keys($input), array_keys($spec)) as $unknown) {
            $this->fail("{$path}.{$unknown}", 'This setting is not supported.');
        }
        $out = [];
        foreach ($spec as $key => $rule) {
            $value = $this->field($input[$key] ?? null, $rule, "{$path}.{$key}");
            if ($value !== null) {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    /** @param string|array<string|int, mixed> $rule */
    private function field(mixed $value, string|array $rule, string $path): mixed
    {
        $definition = is_array($rule) ? $rule[0] : $rule;
        $required = str_starts_with($definition, '!');
        $parts = explode(':', ltrim($definition, '!'));
        if ($value === '' || $value === []) {
            $value = null;
        }
        if ($value === null) {
            if ($required) {
                $this->fail($path, 'This field is required.');
            }

            return null;
        }

        return match ($parts[0]) {
            'text' => $this->text($value, (int) $parts[1], $path, $required),
            'enum' => in_array($value, explode('|', $parts[1]), true) ? $value : $this->fail($path, 'Choose one of the allowed options.'),
            'icon' => in_array($value, self::ICONS, true) ? $value : $this->fail($path, 'Unknown icon.'),
            'bool' => is_bool($value) ? $value : $this->fail($path, 'Must be true or false.'),
            'int' => is_int($value) && $value >= (int) $parts[1] && $value <= (int) $parts[2]
                ? $value : $this->fail($path, "Must be a whole number from {$parts[1]} to {$parts[2]}."),
            'media' => $this->mediaRef($value, $path),
            'link' => $this->link($value, $path),
            'nodes' => $this->nodes($value, $path),
            'list' => $this->list($value, (int) $parts[1], (int) $parts[2], is_array($rule) ? $rule['of'] : [], $path),
            default => $this->fail($path, 'Unsupported field.'),
        };
    }

    private function text(mixed $value, int $max, string $path, bool $required): ?string
    {
        if (! is_string($value)) {
            return $this->fail($path, 'Must be text.');
        }
        // Plain text only: control characters (other than newlines and tabs) are removed.
        $clean = trim((string) preg_replace('/[^\P{C}\n\t]/u', '', str_replace("\r\n", "\n", $value)));
        if ($clean === '') {
            return $required ? $this->fail($path, 'This field is required.') : null;
        }
        if (mb_strlen($clean) > $max) {
            return $this->fail($path, "Must be at most {$max} characters.");
        }

        return $clean;
    }

    private function mediaRef(mixed $value, string $path): ?string
    {
        if (! is_string($value) || ! preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/', $value)) {
            return $this->fail($path, 'Choose an image from the media library.');
        }
        $this->media[] = $value;

        return $value;
    }

    /** @return array{label: string, href: string}|null */
    private function link(mixed $value, string $path): ?array
    {
        if (! is_array($value) || array_diff(array_keys($value), ['label', 'href']) !== []) {
            return $this->fail($path, 'A link needs a label and an address.');
        }
        $label = $this->text($value['label'] ?? null, 40, "{$path}.label", true);
        $href = is_string($value['href'] ?? null) ? trim($value['href']) : '';
        if (! SafeLink::valid($href)) {
            return $this->fail("{$path}.href", 'Use a web address (https://...), an email (mailto:), a phone (tel:) or a page path (/...).');
        }

        return $label === null ? null : ['label' => $label, 'href' => $href];
    }

    /** @return list<array<string, mixed>>|null */
    private function nodes(mixed $value, string $path): ?array
    {
        if (! is_array($value) || ! array_is_list($value) || count($value) > 60) {
            return $this->fail($path, 'Text content must be a list of at most 60 paragraphs.');
        }
        $out = [];
        foreach ($value as $i => $node) {
            $type = is_array($node) ? ($node['type'] ?? null) : null;
            $at = "{$path}.{$i}";
            if (! is_array($node)) {
                $this->fail($at, 'Invalid paragraph.');

                continue;
            }
            switch ($type) {
                case 'paragraph':
                case 'heading':
                case 'quote':
                    if (array_diff(array_keys($node), ['type', 'text']) !== []) {
                        $this->fail($at, 'Invalid paragraph.');

                        break;
                    }
                    $max = ['paragraph' => 3000, 'heading' => 150, 'quote' => 600][$type];
                    $text = $this->text($node['text'] ?? null, $max, "{$at}.text", true);
                    if ($text !== null) {
                        $out[] = ['type' => $type, 'text' => $text];
                    }
                    break;
                case 'list':
                    $items = $node['items'] ?? null;
                    if (array_diff(array_keys($node), ['type', 'items']) !== [] || ! is_array($items) || ! array_is_list($items) || $items === [] || count($items) > 30) {
                        $this->fail($at, 'A list needs 1 to 30 items.');

                        break;
                    }
                    $clean = [];
                    foreach ($items as $j => $item) {
                        $text = $this->text($item, 300, "{$at}.items.{$j}", true);
                        if ($text !== null) {
                            $clean[] = $text;
                        }
                    }
                    $out[] = ['type' => 'list', 'items' => $clean];
                    break;
                default:
                    $this->fail($at, 'Unknown paragraph type.');
            }
        }

        return $out === [] ? $this->fail($path, 'Add some text.') : $out;
    }

    /**
     * @param  array<string, string>  $of
     * @return list<array<string, mixed>>|null
     */
    private function list(mixed $value, int $min, int $max, array $of, string $path): ?array
    {
        if (! is_array($value) || ! array_is_list($value) || count($value) < $min || count($value) > $max) {
            return $this->fail($path, "Add between {$min} and {$max} items.");
        }
        $out = [];
        foreach ($value as $i => $item) {
            if (! is_array($item) || ($item !== [] && array_is_list($item))) {
                $this->fail("{$path}.{$i}", 'Invalid item.');

                continue;
            }
            $out[] = $this->object($item, $of, "{$path}.{$i}");
        }

        return $out;
    }

    private function fail(string $path, string $message): null
    {
        $this->errors[$path][] = $message;

        return null;
    }
}
