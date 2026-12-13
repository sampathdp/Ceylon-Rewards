# Phase 2 business decisions

## Confirmed on 2026-12-11

1. **One programme per customer account.** Keep one live membership per account and do not automatically link accounts across programmes. Existing global email uniqueness means duplicate email registration requires a manual account-resolution process.
2. **HR verifies eligibility only.** HR may review assigned employee evidence, but central membership staff approve and activate.
3. **Vehicle ownership changes go to manual review.** Preserve ownership history; do not automatically transfer or deactivate a membership.

## Still awaiting client confirmation

| Decision | Safe interim behavior |
| --- | --- |
| Exact validity and renewal terms per programme | Administrator-configured duration; no programme-specific automatic renewal. |
| Eligibility fields, identity checks and age rules for each programme | Configurable required fields; no hidden age or document rule. |
| Membership categories and benefits | Category-based entitlements remain disabled until rules are approved. Existing plan benefits remain available. |
| Corporate access to financial/performance reports | Only operational counts and application CSV are exposed. No financial report is exposed to corporate or HR roles. |
| Public holidays and working calendar for 48-working-hour SLA | Count all 24 hours Monday–Friday, excluding weekends only; no holiday exclusions. Confirm office-hour calendar before using the metric contractually. |
| Import format beyond CSV and employee matching policy | CSV template with preview; no automatic account creation or activation. |
| Email/SMS provider and notification copy | Use existing in-app/database notification path; no paid provider. |
| Logo asset approval and public brand text | Administrators may configure; keep programmes unpublished until reviewed. |
