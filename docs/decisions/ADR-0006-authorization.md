# ADR-0006: Permissions + policies; ownership policies for customers

Status: Proposed

## Context
Roles at launch: Super Admin, Admin, Content Manager; more will come. Authentication and authorization must be separate. BOLA is a top API risk.

## Decision
- Admin authorization: `spatie/laravel-permission` on the `admin` guard. Code checks **permissions** (`partners.update`), never role names; roles are seeded bundles of permissions.
- Record-level rules in Laravel Policies, invoked from FormRequest `authorize()` or controllers.
- Customers have no roles. Access is ownership-based; customer-facing queries are scoped from the authenticated customer (`$customer->cards()`), never by global `find($id)`.
- Safeguards: last Super Admin cannot be removed; no granting permissions you lack; privilege changes require step-up auth and are audited.
- Every route is authenticated by default; public routes are explicit.

## Alternatives
- Hand-rolled roles table: reinvents caching and wildcard handling.
- Role-name checks in code: brittle when roles evolve.
- Full ABAC/OPA: over-engineered now.

## Consequences
+ Roles can change without code changes; consistent BOLA protection; test matrix is mechanical.
− Permission list must be curated; cache must be flushed on role change (handled by the Access module).
