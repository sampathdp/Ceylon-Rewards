# Organization platform architecture

Status: implemented on 2026-12-13 (see the completion report at the end of
[ORGANIZATION_PLATFORM_IMPLEMENTATION_PHASES.md](ORGANIZATION_PLATFORM_IMPLEMENTATION_PHASES.md)).

This document describes how Ceylon Rewards moved from the Phase 2 "corporate organization → membership
programme" model to an organization-first, multi-tenant model in which every organization owns one
public website, its membership configuration, its plans, applications, employee records, partner/offer
assignments and administrators.

## 1. What the audit found

| Area | Before | Observation |
| --- | --- | --- |
| Tenant entity | `corporate_organizations` (name, slug, status) → `membership_programmes` (1..n) | Programme held every useful setting: registration flag, number prefix/padding/sequence, validity, SLA, eligibility fields, landing copy, colours, logo. |
| General scheme | `membership_programmes.slug = 'ceylon-rewards'` with no organization | Every pre-Phase-2 customer, plan and membership was back-filled to it. Its partners/offers were unrestricted. |
| Scoping | `programme_user_assignments` + `ProgrammeAccess` + `programmes.manage` meaning "all programmes" | Correct server-side pattern; reused as `OrganizationAccess`. |
| Customer → tenant | `customer_profiles.membership_programme_id` | One programme per account (business decision 2026-12-11). |
| Partners/offers | `programme_partner_assignments`, `programme_offer_assignments` | Shared partner records, assignment by join table. Reused. |
| Applications, documents, vehicle and employee evidence, CSV imports | `membership_applications`, `application_documents`, `programme_vehicle_records`, `programme_employee_records`, `programme_imports(_rows)` | Workflow is sound; only the owner key changes. |
| Web hosting | Next.js static export to Apache via FTP (ADR-0009 still "proposed") | There is no Node server in production. Pages are static HTML that load data from `/api/v1` in the browser; unknown slugs are served by `_` placeholder pages through `.htaccess`. |
| Global CMS tables | `website_pages`, `website_sections`, `website_settings` | Unused, globally unique slugs, no tenant key. Not reused for organizations. |
| Media | `media_files` + `ImageStore` (sniffs, decodes, re-encodes, strips EXIF) | Reused; a non-square "contain" variant was added. |

## 2. Target model

```
organizations (tenant, ULID public_id, unique slug, status, is_platform)
 ├─ organization_membership_settings (1:1)  registration, number format + sequence, validity, SLA,
 │                                          eligibility fields, landing copy, benefits, terms
 ├─ organization_websites (1:1)             draft | published | suspended | archived, contact, SEO,
 │                                          social links, content_version (cache key)
 ├─ organization_branding (1:1)             logos/favicon (organization_media), 9 colours, fonts,
 │                                          scale, appearance tokens
 ├─ organization_pages (1:n)                slug unique per organization, template, draft blocks,
 │                                          published blocks snapshot, visibility, order, SEO
 ├─ organization_navigation_items (1:n)     header/footer, page or external URL, order, visibility
 ├─ organization_media (1:n)                organization-owned library entries → media_files
 ├─ organization_user_assignments (n:m)     admin ↔ organization with an assignment role
 ├─ organization_partner_assignments (n:m)  shared partner records
 ├─ organization_offer_assignments (n:m)    shared offers (partner must also be assigned)
 ├─ membership_plans.organization_id
 ├─ memberships.organization_id
 ├─ customer_profiles.organization_id       one organization per customer account
 ├─ membership_applications.organization_id
 ├─ organization_employee_records           (renamed from programme_employee_records)
 └─ organization_employee_imports (+ rows)  (renamed from programme_imports / programme_import_rows)
```

`membership_programmes` is kept as a read-only legacy table with a new unique `organization_id`
column that records exactly which organization each programme became. No code writes to it.

### The platform organization

The general Ceylon Rewards scheme becomes an organization with `is_platform = true` and slug
`ceylon-rewards`. It owns the general plans, memberships and customers, keeps unrestricted access to the
full partner network (as the general programme did), and **has no organization website**: the root site
(`/`, `/partners`, …) remains the Ceylon Rewards website. Its slug is reserved, it cannot be suspended,
and registration cannot be closed for it.

## 3. Request routing (public websites)

```
/                         → existing Ceylon Rewards site (unchanged)
/partners, /offers, ...   → existing global pages (static routes win over the dynamic segment)
/{org}                    → organization home page
/{org}/{page}             → any published, visible page of that organization
```

* `src/app/(org)/[org]/page.tsx` and `src/app/(org)/[org]/[page]/page.tsx` render the shared
  `OrganizationSite` engine. The engine reads the organization and page from the address (not from
  route params), exactly like the existing partner pages, so the static export can serve an
  organization created after the build through the `_/` placeholder.
* `.htaccess` rewrites `^[a-z0-9-]+/?$` → `_/index.html` and `^[a-z0-9-]+/[a-z0-9-]+/?$` →
  `_/_/index.html` **after** every existing rule and only when no real file or directory exists, so a
  global page always wins.
* Slugs are validated against one reserved list (`apps/api/config/organizations.php`), mirrored in
  `apps/web/src/lib/org-site/reserved.ts`. A Vitest test fails if any top-level route directory of the
  web app is missing from the list; a PHPUnit test fails if the two lists differ.
* Custom domains/subdomains later: the API resolves an organization by slug through one service
  (`OrganizationResolver`). Adding a `organization_domains` table and a host → slug lookup changes the
  resolver and the web engine's "where am I" function only.

## 4. Data flow and caching

* Public endpoints (`/api/v1/public/sites/...`) only return data when the organization is `active`,
  not the platform organization, and its website is `published`. Otherwise they answer 404, so a
  suspended or draft website is indistinguishable from an unknown one.
* Only `published_blocks` (a snapshot taken at publish time) are exposed. Saving a draft never changes
  what the public sees.
* Public payloads are cached under `org-site:{organization id}:{content_version}:…`. Every change that
  affects the public site (publish, unpublish, branding, navigation, website settings, status) increments
  `content_version` inside the same transaction, which atomically invalidates every cached entry of that
  organization and none of another's.
* Partners/offers on an organization website are read through the assignment tables, with the same
  "active partner, active offer" rules as the global directory.

## 5. Authorization

Two independent checks are required for every organization-scoped admin endpoint:

1. **Ability** (`can:` middleware / `Ability` enum), e.g. `organization-pages.update`.
2. **Scope** (`OrganizationAccess::require`): the actor holds `organizations.manage` (central staff: all
   organizations) or has a row in `organization_user_assignments` for that organization. Out-of-scope
   resources answer **404**, never 403, so identifiers of other tenants cannot be probed.

Child resources (pages, navigation items, media, plans, imports) are always loaded through the
organization in the URL (`$organization->pages()->where('public_id', …)`), so changing an id in the URL
or payload cannot reach another tenant. Media referenced inside page blocks or branding must belong to
the same organization; the block validator rejects anything else.

| Role (seeded) | Scope | Abilities (summary) |
| --- | --- | --- |
| Super Admin (`super_admin`) | all | everything |
| Platform Admin (`admin`) | assigned unless granted `organizations.manage` | all non-privileged abilities |
| Membership Administrator (`membership_admin`) | all | organizations view/create/update/manage, membership operations, applications, reports |
| Organization Administrator (`corporate_admin`) | assigned | organization view/update, website/branding/pages/navigation/media incl. publish, applications view, eligibility, reports, members |
| Organization Content Manager (`organization_content_manager`) | assigned | organization view, website view/manage, branding, pages (no delete), navigation, media |
| Organization HR Administrator (`hr_admin`) | assigned | organization view, applications view, eligibility, employee imports, reports |
| Content Manager (`content_manager`) | assigned | global content plus organization website editing |

Privileged abilities (Super Admin only by default): `users.manage`, `roles.manage`, `settings.update`,
`organizations.create`, `organizations.manage`, `organizations.suspend`.

Organization administrators cannot change an organization's slug, status or ownership, cannot change
assignments, and never see platform settings.

## 6. Page content model

Pages hold an ordered list of typed blocks validated by `App\Modules\Organizations\Support\BlockSchema`:

`hero, rich_text, image, image_text, feature_cards, partner_grid, offer_grid, membership_plans, cta,
stats, testimonials, contact, faq, spacer`.

* Every field has a type, a length limit and, where relevant, an allow-list (alignment, style).
* Text is plain text. "Rich text" is a list of structured nodes (`paragraph`, `heading`, `list`,
  `quote`) rendered by React as text; HTML is never stored and never rendered (`dangerouslySetInnerHTML`
  is not used anywhere in the engine).
* Links must be `https://`, `http://`, `mailto:`, `tel:` or a site-relative path (`/…`).
  `javascript:`/`data:` and protocol-relative URLs are rejected.
* Images reference `organization_media` public ids of the same organization.
* Unknown block types or fields are rejected (422). New block types are added in one PHP class and one
  React component.

## 7. Theming

`organization_branding` produces CSS custom properties (`--org-primary`, `--org-surface`,
`--org-radius`, `--org-heading-font`, …) on the engine's root element. All engine components use only
those variables. Fonts come from a controlled library loaded with `next/font` (self-hosted at build
time; nothing is fetched from a third party by the visitor's browser). Arbitrary font URLs and CSS are
not accepted.

## 8. Assumptions recorded

1. Customers keep one organization per account (Phase 2 decision). The global users table and email
   uniqueness are unchanged.
2. An organization that owned several programmes is split: the oldest programme stays with the
   organization; each additional programme becomes a new organization named after it. This never
   happened in the audited data but is handled and reported.
3. Organization websites start in `draft`. Publishing requires the home page to be published.
4. Static-export hosting renders organization pages in the browser (as partner pages already are).
   Per-organization `<title>`, description, Open Graph and favicon are set at build time for
   organizations that were published when the site was built and in the browser for later ones. Full
   server rendering arrives with ADR-0009's Node hosting without engine changes.
5. External links in navigation are allowed only with `organization-navigation.manage` and are
   validated like block links.
