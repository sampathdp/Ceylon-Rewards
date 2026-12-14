# Organization website feature specification

## 1. Lifecycle

| Website status | Public | Who may set it |
| --- | --- | --- |
| `draft` (initial) | 404 | provisioning; `organization-websites.publish` (unpublish) |
| `published` | visible when the organization is `active` | `organization-websites.publish`; requires a published home page |
| `suspended` | 404 | `organizations.suspend` |
| `archived` | 404, read-only in the admin | `organizations.suspend` |

Organization `status` (`active`, `suspended`, `inactive`) is checked as well: any non-active organization
hides its website and closes registration, whatever the website status.

## 2. Provisioning (on organization creation, one transaction)

1. Validate slug: `^[a-z0-9]+(-[a-z0-9]+)*$`, 3–60 characters, not reserved, unique (unique index
   protects concurrent creation; the loser receives 422 `slug` "already taken"). If no slug is given
   it is generated from the name and suffixed (`-2`, `-3`, …) until free.
2. Insert `organizations`, `organization_membership_settings` (registration closed, generated unique
   number prefix, 12 months, 48 h SLA), `organization_websites` (`draft`), `organization_branding`
   (form values or defaults).
3. Insert default pages (all `draft`, visible) and navigation (header: all six; footer: About,
   Membership).
4. Audit `organization.created` and `organization_website.provisioned`.

Default pages:

| Slug | Template | Default blocks |
| --- | --- | --- |
| `""` (home) | `home` | hero, stats (at a glance), feature_cards (discover), partner_grid (featured, 6), offer_grid (featured, 6), feature_cards (experiences), membership_plans, feature_cards (how it works), feature_cards (QR verification), cta (become a partner) |
| `partners` | `partners` | hero (compact), partner_grid (all, searchable) |
| `offers` | `offers` | hero (compact), offer_grid (all, searchable) |
| `membership` | `membership` | hero (compact), membership_plans, feature_cards (how it works), faq, feature_cards (benefits), cta (register) |
| `how-it-works` | `how_it_works` | hero (compact), feature_cards (how it works), feature_cards (QR verification), faq, cta (membership) |
| `about` | `about` | hero (compact), rich_text (what it is / why it exists / partners / vision), contact, cta (become a partner) |

The structure and copy follow the Ceylon Rewards website's matching pages, using the organization's name.
`organizations:provision-websites --refresh-untouched` re-applies the current defaults to default pages
that no editor has saved or published.

The home page is stored with slug `home` and served at `/{org}`; its slug cannot be changed and it cannot
be deleted or hidden.

## 3. Block schema

All strings are trimmed; `null` is allowed where marked optional. Limits are enforced server-side
(`BlockSchema`) and mirrored by the editor.

| Type | Fields |
| --- | --- |
| `hero` | `heading` (≤150, required), `subheading` (≤400), `image` (media id), `primary_cta {label ≤40, href}`, `secondary_cta`, `size` (`full`,`compact`), `align` (`left`,`center`) |
| `rich_text` | `heading` (≤150), `content` (≤60 nodes: `paragraph {text ≤3000}`, `heading {text ≤150}`, `list {items: ≤30 × ≤300}`, `quote {text ≤600}`) |
| `image` | `image` (required), `caption` (≤200), `width` (`contained`,`full`) |
| `image_text` | `heading`, `text` (≤3000), `image` (required), `image_side` (`left`,`right`), `cta` |
| `feature_cards` | `heading`, `intro` (≤500), `items` (1–12: `title ≤80`, `text ≤400`, `icon` from allow-list) |
| `partner_grid` | `heading`, `intro`, `mode` (`featured`,`all`), `limit` (1–24), `show_search` (bool) |
| `offer_grid` | `heading`, `intro`, `mode` (`featured`,`all`), `limit` (1–24), `show_search` (bool) |
| `membership_plans` | `heading`, `intro`, `show_eligibility` (bool), `show_register` (bool) |
| `cta` | `heading` (required), `text` (≤500), `button {label, href}` (required), `style` (`primary`,`secondary`,`outline`) |
| `stats` | `heading`, `items` (1–6: `value ≤20`, `label ≤60`) |
| `testimonials` | `heading`, `items` (1–9: `quote ≤600`, `name ≤80`, `role ≤80`) |
| `contact` | `heading`, `text` (≤500), `show_email`, `show_phone`, `show_address` (bool) |
| `faq` | `heading`, `items` (1–30: `question ≤200`, `answer ≤1500`) |
| `spacer` | `size` (`sm`,`md`,`lg`) |

A page holds at most 40 blocks. Every block carries a client-generated `id` (`^[a-z0-9-]{6,40}$`) used
as a React key. Unknown types or keys → 422.

Links (`href`): `https://…`, `http://…`, `mailto:…`, `tel:…`, `/…` (site-relative, not `//`), or
`#…`. Maximum 500 characters.

## 4. Branding

| Group | Fields | Validation |
| --- | --- | --- |
| Identity | `logo`, `logo_alt`, `logo_dark`, `favicon` (media ids of this organization), display name, tagline | media must belong to the organization |
| Colours | `primary`, `secondary`, `accent`, `background`, `surface`, `text`, `text_muted`, `button`, `link` | `^#[0-9A-Fa-f]{6}$` |
| Typography | `heading_font`, `body_font`, `nav_font` (optional), `base_font_size` (14–20 px), `heading_scale` (1.1–1.6), `heading_weight` (500–800, step 100), `body_weight` (300–500) | fonts from the library: `manrope`, `inter`, `poppins`, `montserrat`, `dm-sans`, `work-sans`, `nunito`, `cinzel`, `playfair-display`, `lora`, `merriweather`, `cormorant-garamond`, `source-serif`, `system` |
| Appearance | `header_style` (`solid`,`transparent`,`minimal`), `footer_style` (`simple`,`columns`,`dark`), `button_style` (`solid`,`outline`,`pill`), `border_radius` (0–24), `card_style` (`flat`,`bordered`,`shadow`), `container_width` (`narrow`,`standard`,`wide`), `nav_layout` (`left`,`center`,`split`) | allow-lists |

New websites start with the Ceylon Rewards look: background `#050505`, surface and primary `#0B0C10`,
gold `#DFB74A` for secondary, accent and buttons, links `#F5DC8E`, text `#F5F5F7` / `#8B8E96`, Cinzel
headings (weight 600) over Manrope, transparent header, pill buttons, 16 px radius, bordered cards.

## 5. Navigation

Items: `label` (≤40), `page_id` **or** `url` (validated link), `placement` (`header`,`footer`),
`sort_order`, `is_visible`, `open_in_new_tab`. At most 20 per placement. Items that point at an
unpublished or hidden page are omitted from the public payload. The whole list is replaced in one
transaction.

## 6. Media library

Upload: JPEG/PNG/WebP, ≤ 5 MiB, 16–6000 px per side; bytes are sniffed, decoded, resized to fit 2400 px
and re-encoded (PNG keeps transparency; others become JPEG). EXIF and hidden payloads are dropped. Files
are public (they are shown on the website), stored under `organizations/{public_id}/`. Each item has
`alt_text` (≤250) and `title` (≤120). Deletion is refused (409 `media_in_use`) while branding or any page
(draft or published) references the item.

## 7. API

### Admin (`/api/v1/admin`, session + MFA, rate-limited, audited)

| Method & path | Ability | Notes |
| --- | --- | --- |
| `GET organizations` | `organizations.view` | scoped; `q`, `status`, paging |
| `POST organizations` | `organizations.create` | creates + provisions |
| `GET organizations/{o}` | `organizations.view` | overview incl. counts |
| `PUT organizations/{o}` | `organizations.update` | slug/status need `organizations.manage` / `organizations.suspend` |
| `GET/PUT organizations/{o}/membership-settings` | `organizations.view` / `organizations.manage` | |
| `GET/POST organizations/{o}/plans`, `PUT …/plans/{plan}` | `organizations.view` / `organizations.manage` | |
| `GET/PUT organizations/{o}/assignments` | `organizations.view` / `organizations.manage` | partners, offers, administrators |
| `GET organizations/{o}/memberships` | `organization-memberships.view` | |
| `GET organizations/{o}/report`, `report.csv` | `organization-reports.view` | |
| `GET/POST organizations/{o}/imports`, `GET …/{import}`, `POST …/{import}/commit` | `employee-imports.manage` | |
| `GET organizations/{o}/activity` | `audit-logs.view` | organization-related audit entries |
| `GET organization-websites` | `organization-websites.view` | dashboard list |
| `GET/PUT organizations/{o}/website` | `organization-websites.view` / `.manage` | |
| `POST organizations/{o}/website/publish`, `/unpublish` | `organization-websites.publish` | |
| `POST organizations/{o}/website/status` | `organizations.suspend` | suspended / archived / draft |
| `GET organizations/{o}/website/preview?page=` | `organization-pages.view` | draft content |
| `GET/PUT organizations/{o}/branding` | `organization-branding.view` / `.manage` | |
| `GET/POST organizations/{o}/pages`, `PUT pages/order` | `organization-pages.view` / `.create` / `.update` | |
| `GET/PUT/DELETE organizations/{o}/pages/{page}` | `.view` / `.update` / `.delete` | `lock_version` required on PUT (409 `page_conflict`) |
| `POST organizations/{o}/pages/{page}/publish`, `/unpublish` | `organization-pages.publish` | |
| `GET/PUT organizations/{o}/navigation` | `organization-navigation.view` / `.manage` | |
| `GET/POST organizations/{o}/media`, `PUT/DELETE …/media/{media}` | `organization-media.view` / `.manage` | |

### Public (`/api/v1/public`, no session)

| Path | Returns |
| --- | --- |
| `GET sites` | published sites: slug, name, page slugs (build-time params and sitemap) |
| `GET sites/{slug}` | name, website settings, branding tokens + asset URLs, navigation, page index |
| `GET sites/{slug}/pages/{page}` | published page: title, SEO, blocks (media resolved to URLs) — `home` for the home page |
| `GET sites/{slug}/partners?q=&category=&featured=&page=` | assigned active partners |
| `GET sites/{slug}/offers?q=&category=&featured=&page=` | assigned active offers of assigned partners |
| `GET sites/{slug}/membership` | registration state, plans, eligibility labels, landing copy, benefits, terms |
| `GET organizations` | organizations with open registration (replaces `public/programmes`) |

## 8. Admin UI

* **Organizations** (list, search, status filter, create dialog with organization + website + branding
  sections).
* **Organization detail** with permission-filtered tabs: Overview, Website, Branding, Pages, Navigation,
  Membership settings, Plans, Members, Applications, Partners & offers, Administrators, Reports,
  Employee imports, Activity.
* **Page editor**: add/reorder/remove blocks from a palette, per-block forms (no JSON, HTML or CSS),
  media picker, SEO fields, save draft, preview, publish/unpublish, optimistic-lock conflict message.
* **Branding editor** with live preview of header, buttons, cards and typography.
* **Navigation manager**: header/footer lists, page picker or external link, reorder, visibility.
* **Media library**: grid, search, upload, alt text, delete-if-unused; reused as a picker.
* **Organization Websites**: dashboard of every accessible website with status, URL, page counts and
  quick actions.
* **Page editor route**: `/admin/organizations/{organizationId}/pages/{pageId}`.
* **Preview**: `/admin/organizations/{organizationId}/preview/{pageSlug}` renders draft content with the
  real rendering engine (`GET organizations/{o}/website/preview?page=`, served `Cache-Control: no-store,
  private`). In the static export both routes are `_` placeholders that read the real ids from the URL;
  `public/.htaccess` rewrites them.
* The old `/admin/programmes` routes redirect to `/admin/organizations`.
