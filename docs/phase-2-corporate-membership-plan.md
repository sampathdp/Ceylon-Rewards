# Phase 2 corporate membership architecture and gap analysis

Audited 2026-12-11 against the current Laravel API and Next.js website/admin panel. Phase 1 work is present in the working tree. This phase extends the existing account, membership, card, audit and permission modules.

## Confirmed rules

- One customer account belongs to one programme. Keep the existing one-live-membership-per-customer database constraint and do not merge customer identities across programmes.
- HR verifies eligibility but cannot activate membership. Central membership staff retain activation authority.
- Vehicle ownership changes require manual review. No automatic transfer or cancellation.

## Gap analysis

| Area | Status | Evidence and implementation direction |
| --- | --- | --- |
| Customer identity and profile | Already implemented and reusable | `users`, `customer_profiles`, `RegisterCustomer`, `me` routes. Add a programme link to the profile; preserve current registration security and account enumeration protections. |
| Membership, plan, history and renewal | Partially implemented and requiring enhancement | `memberships`, `membership_plans`, `membership_status_history`, `membership_renewals`, `CreateMembership`. Add programme links, configurable numbers and validity; keep the one-live-membership rule and existing status history. |
| Corporate organizations and programmes | Missing and requiring implementation | Add organizations and programmes, status/branding/eligibility configuration, merchant/offer assignments and statistics. No existing corporate tables found. |
| Applications, review and resubmission | Missing and requiring implementation | Use a separate application record and history; approval creates or activates an existing membership through current actions, never a second entitlement engine. |
| Supporting documents | Partially implemented and requiring enhancement | `media_files` and `private_media` exist; create an application-document link, private upload/download endpoint and review history. No document-serving route exists yet. |
| Corporate/HR scoping | Partially implemented and requiring enhancement | Existing admin guard, MFA, roles, abilities and gates can be reused. Add programme assignments and scope every corporate query, document and export server-side. |
| Vehicle and employee eligibility | Missing and requiring implementation | Programme-configured fields with typed vehicle/employee records and historical review events. No automatic ownership transfer or HR activation. |
| Bulk import | Missing and requiring implementation | CSV preview/commit with template, per-row validation, duplicates, isolated history and summary; imports do not activate memberships. Excel support awaits dependency decision. |
| Portal and card | Partially implemented and requiring enhancement | `MyMembershipController`, `MyCardController`, digital card and QR verification already exist. Include programme branding in current responses and show application status. Keep current secure QR token flow. |
| Notifications and reporting | Partially implemented and requiring enhancement | Laravel database/email notifications and membership event listener exist. Add application events and scoped programme reports. No paid provider is added. |

## Data and compatibility approach

Use `corporate_organizations`, `membership_programmes`, `programme_user_assignments`, `programme_partner_assignments`, `programme_offer_assignments`, `membership_applications`, `membership_application_events`, `application_documents`, `programme_vehicle_records`, `programme_employee_records`, `programme_imports` and `programme_import_rows` where the existing schema has no equivalent. Add nullable programme foreign keys to existing customers, plans and memberships, backfill existing memberships to a seeded general Ceylon Rewards programme, and retain existing API routes. The globally unique `users.email` and the confirmed one-programme-per-account rule mean an existing account cannot silently join another programme.

The existing `memberships.live_slot` unique index enforces one live membership per customer. Number allocation locks the programme row and its `next_number` counter, backed by the existing unique membership-number index. Existing `CRM-*` numbers are never rewritten. New programme numbers use configured prefix and padded sequence. Programme visibility is enforced in API queries, not merely in the UI.

## Implementation stages and tests

1. Add reversible schema and seed the general programme without changing old membership records or numbers. Test clean migration, constraints and backfill.
2. Add admin programme CRUD, assignments and scoped corporate roles. Test cross-organization IDOR and permissions.
3. Add programme registration/application, validation, documents and review actions. Test duplicate prevention, approval, rejection, resubmission, private storage and history.
4. Add HR verification and CSV import preview/commit. Test validation, duplicates, partial failures and import history; no automatic activation.
5. Extend portal/card/QR, notifications and reports. Test entitlement checks and privacy.
6. Run full backend/frontend suites, static analysis, builds and static export. Update deployment, API and database documentation.

## Implementation status (2026-12-11)

| Area | Status | Evidence |
| --- | --- | --- |
| Schema and general-programme backfill | Implemented | `2026_12_11_000100_create_corporate_programme_foundation.php`; clean MySQL migration exercised by the focused feature test. |
| Programme and organization management | Implemented | `Modules/Corporate` CRUD, plans, logo upload and assignments; `/admin/programmes` pages. |
| Member application and secure documents | Implemented | Encrypted answers, private media access, review events, request/resubmit and member application panel. |
| Eligibility and corporate access | Implemented | Server-side programme assignments, HR verification, central approval/activation and manual vehicle-change records. |
| CSV import and reports | Implemented for confirmed scope | CSV preview/commit and scoped operational reports. Excel and contractual monthly snapshot rules await business confirmation. |
| Notifications | Implemented in-app | Application decisions, existing membership status events and scheduled expiry reminders; no paid provider. |
| Verification | Code verified; local setup required | Full Laravel suite passed 598/598 tests (5,707 assertions); Pint and Larastan passed. Frontend lint, TypeScript and 75/75 Vitest tests passed. Static export and sitemap checks passed. The local database also needs `ReferenceDataSeeder` after migrations so admin permissions expose the new navigation. GitHub Actions, hosted release and end-to-end browser review remain unverified. |

## Completion status

Phase 2 is **not fully complete against the entire brief**. The confirmed programme, application, eligibility, access and import foundations are implemented. Business-dependent categories, renewal terms, vehicle transfers, financial report access, contractual monthly employee reports and Excel import remain deferred. The admin pages currently expose programme management, organization create/edit, applications, scoped memberships, reports and CSV imports, but eligibility fields and assignments use technical JSON/public-ID inputs rather than guided editors. The local database previously lacked the new role permissions, making the new navigation invisible; the reference seeder has now been run locally and added to the setup instructions. Hosted deployment and browser acceptance remain unverified.

## Release risk

The production backend and static frontend are deployed in separate manual stages. Migrations must run after backend upload while the API is in maintenance mode, before frontend export. Back up the database and preserve all existing membership history. Programme-specific public registration remains unavailable until a programme is explicitly activated and registration enabled.

The admin panel shows **Programmes** and **Applications** only to roles with the corresponding abilities. Existing databases must rerun the idempotent `ReferenceDataSeeder` after this release. No corporate organizations are created automatically; operators create approved organizations and programmes in the new admin UI. Other requested business rules still await the decisions in `phase-2-business-decisions-required.md`.
