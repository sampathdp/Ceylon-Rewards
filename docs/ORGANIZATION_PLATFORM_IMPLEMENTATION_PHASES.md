# Organization platform: implementation phases and completion report

Related documents:
[architecture](ORGANIZATION_PLATFORM_ARCHITECTURE.md) ·
[migration plan](PROGRAMME_TO_ORGANIZATION_MIGRATION_PLAN.md) ·
[website feature specification](ORGANIZATION_WEBSITE_FEATURE_SPECIFICATION.md)

Status date: 2026-12-13. Nothing in this document has been deployed. No production data was read or
changed. Nothing has been committed.

## 1. Phases

| # | Phase | Main artefacts | State |
| --- | --- | --- | --- |
| 0 | Repository audit, architecture and migration plan | the three documents linked above | done |
| 1 | Schema: organizations as the tenant root | migration `2026_12_13_000100_create_organization_platform.php` (additive, reversible; renames Phase 2 tables, back-fills `organization_id`, creates the platform organization `ceylon-rewards`) | done, tested |
| 2 | Organizations module and provisioning | `app/Modules/Organizations` (`CreateOrganization`, `WebsiteProvisioner`, `DefaultWebsite`, `Slugs`), `config/organizations.php` | done, tested |
| 3 | RBAC and tenant scoping | 21 organization abilities in the `Ability` enum, 7 roles in `ReferenceDataSeeder`, `organization_user_assignments`, scope checks returning 404 outside the tenant | done, tested |
| 4 | Website CMS API | websites, branding, pages (draft `blocks` + `published_blocks`, `lock_version`), navigation, media, preview, publish/suspend/restore | done, tested |
| 5 | Public site API | `/public/sites/{slug}` (+ pages, membership, partners, offers), cache keyed on `content_version` | done, tested |
| 6 | Organization-scoped membership operations | settings, plans, applications, members, reports, employee imports, partner/offer assignments, administrators; Corporate module moved onto organizations | done, tested |
| 7 | Public renderer (web) | `src/app/(org)/[org]`, `src/app/(org)/[org]/[page]`, `src/components/org-site/*`, `src/lib/org-site/*` | built and unit-tested; not browser-tested |
| 8 | Admin UI (web) | Organizations, Organization detail tabs, Organization websites, page editor, branding editor, navigation manager, media library, preview | built, typechecked, linted; not browser-tested |
| 9 | Operator tooling | `organizations:provision-websites`, `organizations:verify-migration` | done, run on a scratch database |
| 10 | Documentation | `docs/api/ENDPOINTS.md`, `docs/database/*` (regenerated, 73 tables), `docs/database/INDEX-STRATEGY.md`, this file | done |

## 2. Evidence

All backend tests ran against the isolated MySQL test database `ceylon_rewards_test` (127.0.0.1:3306),
not against mocks. The migration commands ran against a separate scratch database.

| Check | Command | Result |
| --- | --- | --- |
| Full backend suite | `php artisan test --compact` | **616 / 616 passed, 6181 assertions** (baseline before this work: 599 / 599) |
| Static analysis | `vendor/bin/phpstan analyse` (Larastan) | 0 errors |
| Formatting | `vendor/bin/pint` | clean |
| Migration verification | `php artisan organizations:verify-migration` (scratch DB) | OK, exit 0 |
| Provisioning | `php artisan organizations:provision-websites` (scratch DB, run twice) | exit 0, idempotent |
| Web typecheck | `npm run typecheck` | clean |
| Web unit tests | `npx vitest run` | 13 files, **81 / 81 passed** |
| Web lint | `npm run lint` | 2 errors, both in files this work did not touch (`src/app/(site)/membership/page.tsx:113`, `src/components/sections/Hero.tsx:57`: `<a>` to internal pages) |
| Production build | `NODE_ENV=production npx next build` (static export) | succeeded; `_` placeholders generated for `/{org}`, `/{org}/{page}` and the admin organization routes |

New test files:

* `tests/Feature/Api/OrganizationWebsiteTest.php` (11 tests). Covers:
  * provisioning, and that both commands can run again safely
  * slug rules: unique, reserved, invalid, auto-suffixed
  * platform admins cannot create or suspend organizations
  * public resolution of draft, unknown, platform, suspended and restored sites
  * publishing requires a published home page
  * drafts stay private; preview is sent as `no-store`
  * block schema validation: unknown types, extra props, `javascript:`, protocol-relative links, foreign media
  * optimistic-lock conflicts
  * branding fonts, colours and media-in-use rules
  * navigation link safety
  * cross-tenant isolation for a content manager
  * registration into an open organization
* `tests/Feature/Api/OrganizationMembershipTest.php` (6 tests). Covers:
  * scoped HR verification plus central approval, with membership number format `CR/HNB/0001`
  * a suspended organization loses entitlement
  * a foreign plan is rejected with 409 `organization_mismatch`
  * employee import
  * private document access
  * vehicle change review
  * application queue scoping, with 404 for another organization
* `tests/Unit/OrganizationContractTest.php`. Keeps the backend and frontend in step:
  * reserved slugs are the same in the API config and `reserved.ts`
  * every allowed font has a face in the renderer
  * every block type has both a renderer and an editor form
  * `SafeLink` cases
* `apps/web/src/lib/org-site/org-site.test.ts` (6 tests): slug rules, theme colour sanitising and
  contrast, font variables.

Updated tests:

* `AbilityContractTest`, `ModelContractTest`, `RoleBasedAccessTest`, `SchemaIntegrityTest`: new counts
  and names.
* `PartnerSearchTest`: keeps the platform organization through truncation.
* `ProgrammeCorporateTest`: its scenarios are ported into `OrganizationMembershipTest`. The original file
  is kept at `apps/api/legacy/phase2-programme/tests/ProgrammeCorporateTest.php.txt`.

## 3. Completion report

### 3.1 Fully implemented and tested (backend, real MySQL)

* Organization CRUD:
  * slug validation against the reserved list
  * status lifecycle (active / suspended / archived)
  * audit logging of every change
* Automatic website provisioning on create:
  * draft website
  * branding
  * six default pages (home, partners, offers, membership, how-it-works, about)
  * default navigation
* Branding:
  * 9 validated HEX colours
  * 13 allowed fonts
  * appearance settings
  * logos and favicon from the organization's own media only
* Structured CMS:
  * 14 block types, validated by `BlockSchema`
  * no HTML or CSS input anywhere
  * links checked by `SafeLink`
  * draft and published snapshots
  * optimistic locking
* Navigation manager. Internal pages, or external `https`/`mailto`/`tel` links only.
* Organization media library:
  * uploads go through the existing `ImageStore` (re-encoded)
  * a file cannot be deleted while a page or branding uses it
* Preview / publish workflow:
  * website states draft / published / suspended / archived
  * publishing requires a published home page
  * a suspended organization or website stops serving publicly
* Public site API:
  * `content_version` cache keys, so a cached site is never served under another organization's key
  * `no-store` on preview responses
  * the platform organization is never served at `/{slug}`
* Membership operations scoped to the organization:
  * membership settings, plans and applications
  * members and reports
  * employee imports
  * partner/offer assignments and administrators
* Tenant isolation is enforced in the API:
  * each request is checked for both the ability and an assignment
  * a request outside the caller's organization gets 404
  * tests cover the cross-tenant cases
* RBAC: 21 organization abilities and 7 roles (Super Admin, Platform Admin, Organization Administrator,
  Organization Content Manager, Organization HR Administrator, plus the existing Membership and
  Corporate administrators).
* Data migration:
  * additive and reversible, with nothing deleted
  * every legacy `membership_programme_id` column kept
  * Programme rows mapped one-to-one (`membership_programmes.organization_id`)
  * already-issued membership numbers never reissued
* Compatibility aliases (deprecated, still working):
  * `/public/programmes`
  * `/me/programme*`
  * the `programme` key in payloads
  * the `programme` registration field
  * the `?programme=` register link

### 3.2 Needs business configuration (code is ready; values are a business decision)

* Each organization's membership settings:
  * whether registration is open (closed by default except for the platform)
  * membership number prefix and format
  * validity and SLA
  * eligibility fields
* Membership plans per organization (prices, durations).
* Which partners and offers are assigned to each organization.
* Who the organization administrators, content managers and HR administrators are.
* Real content, logos and colours for each organization website. The provisioned pages are generic
  placeholders and must be edited before publishing.
* `config/organizations.php` `reserved_slugs`, if new top-level site routes are added. The
  contract test fails until `reserved.ts` is updated to match.
* `ORGANIZATION_SITE_CACHE_TTL` (default 600 seconds).

### 3.3 Partially implemented / not verified end to end

* **Web UI has not been browser-tested.** The public organization renderer and all new admin screens are
  verified only by typecheck, lint, unit tests and a successful production build. A manual smoke test
  against a running API is still required:
  * create an organization, then edit branding, pages and navigation
  * preview, then publish
  * view `/{slug}` and `/{slug}/{page}`
  * check that an org content manager cannot see another organization
* **SEO in the static export.** Because production is a static export, organization pages are rendered
  client-side from a `_` placeholder. Title, description and `robots` are set in the browser, not in the
  initial HTML. Crawlers that do not run JavaScript see placeholder metadata.
* **Sitemap.** Published organization pages are added to `sitemap.xml` at build time only. A site
  published after the last build appears only after the next web build.
* **Apache rewrites.** `/{org}` and `/{org}/{page}` (excluding `api`, `admin`, `backend`, `_next`) and
  the admin organization routes were added to `public/.htaccess`. They are not tested on a real Apache
  server.
* The customer component file is still named `ProgrammeBenefits.tsx`. It exports `OrganizationBenefits`
  and uses the new endpoints; only the file name is legacy.
* `ADMIN-PANEL.md` still describes the Phase 2 programme screens and permission names. The
  organization equivalents are documented in the feature specification.

### 3.4 Not implemented

* Custom domains per organization (only path-based `/{slug}` routing exists).
* An OpenAPI file. The repository has none; `docs/api/ENDPOINTS.md` is the endpoint catalogue and has
  been updated.
* Dropping the legacy `membership_programme_id` columns and the `membership_programmes` table. This is
  deliberately deferred; see section 4 of the migration plan.
* Server-side rendering or incremental regeneration of organization pages. This would need a Node
  runtime instead of the static Apache export.
* Page version history beyond one draft and one published snapshot. Changes are recorded in the audit log.

## 4. Known limitations and risks

* `CardVerificationApiTest` has a rare existing flake: a random token can contain the membership id.
  It failed once during this work and passed on rerun. It is unrelated to this change.
* Before migrating production, the operator must follow section 2 of the migration plan:
  1. Take and verify a backup.
  2. Turn on maintenance mode.
  3. `migrate`.
  4. Run the seeder.
  5. `organizations:provision-websites`.
  6. `organizations:verify-migration`, which must print OK.
* Once new organization content exists, roll forward rather than rolling the schema back.
* Superseded Phase 2 source files were moved, not deleted, to `apps/api/legacy/phase2-programme/`.
