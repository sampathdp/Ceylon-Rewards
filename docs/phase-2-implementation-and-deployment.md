# Phase 2 implementation and release notes

## Architecture

The customer account remains in `users` and `customer_profiles`. An account is assigned to exactly one `membership_programme`. The existing one-live-membership-per-customer constraint stays in place. Historical memberships retain their existing numbers. The new migration backfills the general Ceylon Rewards programme and adds nullable programme foreign keys to preserve legacy rows. A programme's `next_number` is locked during allocation; `memberships.membership_number` remains unique.

Corporate organizations can own several programmes. Programme configuration includes status, registration availability, colours, logo, public landing copy, eligibility fields, number prefix/padding, validity months and approval SLA. The `programme_user_assignments` table scopes corporate and HR staff. Partner and offer assignments scope the signed-in member catalogue.

Applications and their events are separate from the membership entitlement. The application answer payload and import email are encrypted at rest. Identity documents use the existing private media disk and are served only through ownership or assigned-programme authorization. Approval creates a pending membership; central staff activate it through the existing activation action. Vehicle changes remain in a disputed record until manually verified. HR verification and CSV import never activate a membership.

## Permission matrix

| Action | Super administrator / membership administrator | Assigned corporate administrator | Assigned HR administrator | Member |
| --- | --- | --- | --- | --- |
| Manage organizations, programmes, plans and assignments | Yes | No | No | No |
| View assigned programme applications and members | Yes | Yes | Applications only | Own records only |
| Review documents and verify eligibility | Yes | Yes | Yes | No |
| Approve or reject applications | Yes | No | No | No |
| Activate a corporate membership | Yes, after approved application | No | No | No |
| Preview and commit employee CSV | Yes | No | Yes | No |
| View programme counts and application export | Yes | Assigned programme | Assigned programme | No |
| Submit application or upload evidence | No | No | No | Own programme only |

Every corporate/HR API call checks the actor's ability and programme assignment on the server. General admin membership routes cannot create an active corporate membership directly. Private documents, reports and CSV import rows are scoped server side.

## Programme setup

1. Create an organization and programme in `/admin/programmes`. Registration starts closed. Configure eligibility fields using objects with `key`, `label`, `type` (`text`, `date`, `number`, `document`) and `required`.
2. Confirm the number prefix, validity, price/currency, SLA, legal registration wording, and eligibility policy with the client. Create a plan. Its duration is copied from the programme at creation; changing programme validity later does not rewrite existing plans or memberships. Upload a logo, then assign partner/offer public IDs and corporate/HR admin public IDs. Assign the relevant admin role before adding an admin to a programme.
3. Enable registration only after the public copy and fields are approved. Share `/register?programme=<slug>`. A customer account remains assigned to this one programme. An existing email must be resolved manually; the system does not silently merge or transfer accounts.
4. The customer submits the application in `/account/membership` and uploads requested evidence there. HR verifies employee or vehicle eligibility. Central membership staff review and approve. Approval creates a pending membership; central staff activate it after business checks.

CSV import template: UTF-8 `email,employee_number`, up to 1,000 data rows and 1 MiB. Preview validates rows and detects duplicate emails/numbers. Commit creates **pending** employee evidence for accounts already assigned to that programme; it never creates accounts or memberships. Import history and outcomes remain available to authorized staff. Excel is not enabled.

## Release sequence

Local verification on 2026-12-11: 598/598 Laravel tests (5,707 assertions), Pint, Larastan, frontend ESLint and TypeScript, 75/75 Vitest tests, Prettier, npm and Composer audit gates, and static export plus route/sitemap validation passed. The static export was also confirmed to fail when the catalogue API was unavailable, including after a previous successful build had populated Next.js's fetch cache. GitHub Actions and the hosted environment have not been exercised from this workspace.

1. Run CI and inspect the migration and backup plan. Take a verified database backup. Confirm the host has the `private_media` disk outside the public document root and the existing encryption `APP_KEY` is retained.
2. Put the API in maintenance mode. Upload the Phase 2 backend. Run `php artisan migrate --force` from `apps/api` on the production host after confirming the selected database. The additive migration is `2026_12_11_000100_create_corporate_programme_foundation.php`. Run the reference data seeder to add the new roles and permissions using the project's normal deployment command. Do not run `migrate:fresh` in production.
3. Bring the API up, check `/api/v1/health`, current customer and admin login/MFA, an existing card QR, public partners/offers, and the new programme endpoints. Deploy the matching static frontend export with the existing two-stage workflow. Verify `/admin/programmes`, `/admin/applications`, `/account/membership` and programme registration links.
4. Keep new corporate programme registration closed until the client confirms each programme's terms and branding. Use a nonproduction programme to rehearse application submission, HR verification, approval, activation, CSV preview and scoped reports.

Rollback: restore the previous API/frontend artifacts while retaining the additive schema and existing `APP_KEY`. Do not drop programme tables after accepting real applications. Any database restore or destructive down-migration requires an operator decision because it can remove new programme data.

## Pending decisions and limitations

See [phase-2-business-decisions-required.md](phase-2-business-decisions-required.md). The system counts Monday through Friday for the SLA without public holidays. Physical card production, automated renewal, age policy, financial reporting permissions, contractual monthly employee reports, Excel import and vehicle transfer remain outside the confirmed workflow. Admin eligibility fields and assignments currently use JSON/public-ID inputs; guided editors are a further usability improvement. In-app notifications use the existing inbox; paid SMS or email requires provider approval.
