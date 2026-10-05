# ADR-0015: One `users` table, with the account type enforced by the database

Status: Proposed. Amends ADR-0005 (authentication) and ADR-0006 (authorization).

## Context
ADR-0005 chose two identity tables (`customers`, `admin_users`) so that a customer can never become privileged through a data mistake. The Phase 2 brief specifies a single `users` table with `customer_profiles` and `admin_profiles`, and its own `roles` / `permissions` / `role_permissions` / `user_roles` tables. The security goal of ADR-0005 still stands and is not negotiable.

## Decision
Follow the brief's table list, and move the guarantee from "separate tables" into the database:

- `users.type` (`customer` | `admin`) is immutable (CHECK on the vocabulary, model guard in code, and `ON UPDATE RESTRICT` on the composite FK below).
- `customer_profiles` and `admin_profiles` have a constant `user_type` column (CHECK) and a **composite FK** `(user_id, user_type) -> users(id, type)`. A profile can exist only for a user of the matching type.
- Tables that must belong to a customer or an admin reference the **profile table**, not `users`: `memberships.customer_id -> customer_profiles.user_id` and `user_roles.user_id -> admin_profiles.user_id`. An admin account therefore cannot hold a membership, and a customer cannot be assigned a role, without any trigger or application check.
- `type` and `status` are not mass-assignable on `User`; both are set by explicit actions.
- Roles and permissions are our own four tables instead of spatie/laravel-permission. Code still checks **permission names**, never role names (ADR-0006).
- Authentication (Phase 3) keeps two guards (`customer`, `admin`), each scoped to one `users.type`, with separate cookies, session lifetimes and routes, and mandatory MFA for admins (ADR-0005 unchanged in that respect).

## Alternatives
- Two tables as in ADR-0005: simplest to reason about, but contradicts the specified schema and needs a UNION for "all accounts" concerns (notifications, audit actors, authentication events), which would then need polymorphic references with no foreign keys.
- One table with role flags and no type constraint: rejected; privilege escalation becomes a data bug.
- Triggers to enforce type rules: harder to test/deploy than declarative constraints.

## Consequences
+ Single credential store, single FK target for actors in audit, notifications and security events, so those tables keep real foreign keys.
+ Type rules are enforced by constraints and covered by tests (`IdentityAndAccessTest`).
- Composite FKs and a constant discriminator column are unusual; the migration comments and ERD explain them.
- Own roles/permissions tables mean we maintain the (small) authorization schema and the permission cache ourselves.
