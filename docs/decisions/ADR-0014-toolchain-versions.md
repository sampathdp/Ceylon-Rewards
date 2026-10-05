# ADR-0014: Toolchain versions and Phase 1 scope decisions

Status: Proposed

## Context
Phase 0 deliberately left framework versions unpinned until the scaffold existed. Phase 1 created the scaffold and surfaced a few decisions worth recording.

## Decision
- **Backend:** Laravel 13.34 (`laravel/laravel` skeleton at install time), PHP `^8.3` in `composer.json` (CI runs 8.4; local development used 8.5), MySQL 8.4, Larastan 3 at level 6 (raise over time), Laravel Pint (Laravel preset), PHPUnit.
- **Frontend:** Next.js 16.3.8, React 19.2.8, Tailwind 4, TypeScript strict, ESLint 9 flat config, Vitest, Prettier 3. Node 20 in CI.
- **Tests run against MySQL**, not SQLite; `phpunit.xml` carries local defaults, CI overrides with `DB_*`.
- **Not installed yet (deferred to the phase that needs it, YAGNI):** Sanctum, spatie/laravel-permission, Horizon, S3 Flysystem driver, predis/phpredis dependency in the app (the driver is config-only), Scramble/OpenAPI, Pest, `packages/types`, `packages/ui`.
- **Removed from the Laravel skeleton:** `users` model/migration/factory and the web guard (identity is separate `customers`/`admin_users`, ADR-0005), Vite/Tailwind front-end assets and web routes (API only), Laravel Boost agent instructions shipped in the skeleton.
- **Prettier applied repo-wide once** (cosmetic only) so `format:check` can gate CI.

## Alternatives
- Pest from day one: nicer syntax, but PHPUnit is the skeleton default and Phase 0 allowed either; can be adopted later without rewriting (Pest runs PHPUnit tests).
- Larastan level 8 now: nothing to analyse yet; raising the level is cheap later.

## Consequences
+ A reproducible, verified baseline; later phases add dependencies only with a feature that uses them.
− PHP `^8.3` floor means CI must keep testing the lowest supported version once production PHP is chosen (Open Question Q1).

## Update (Phase 1 follow-up)

Owner decision: no Docker for local development, and a single CI workflow file (`.github/workflows/ci.yml`) instead of three. The `infrastructure/` folder (compose, Dockerfile) was removed. Docker references elsewhere in the Phase 0 docs describe an optional production option only, decided with hosting (Q1).
