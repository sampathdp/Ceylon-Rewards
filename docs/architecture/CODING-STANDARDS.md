# Ceylon Rewards — Coding Standards

Status: Phase 0 proposal. Enforced by tooling in CI wherever possible; prose rules are the fallback.

## 1. Universal

- Names are English, intention-revealing, no abbreviations beyond industry-standard (id, url, api, dto).
- Match surrounding code first; these rules apply where nothing exists yet.
- Comments explain **why** (constraint, trade-off, non-obvious rule), not what. No commented-out code, no `TODO` without an owner/issue link.
- Small functions, early returns, no deep nesting (> 3). YAGNI: no abstraction until a second use or a boundary requires it.
- Every behavior change ships with a test; every bug fix ships with a regression test.
- Conventional Commits (`feat:`, `fix:`, `refactor:`, `docs:`, `chore:`, `test:`), as already used in this repo. One logical change per PR; PR description states what/why/how tested.
- Architecturally significant change → ADR in `docs/decisions/` in the same PR.
- Secrets never in code, tests, fixtures, logs or commit history.

## 2. PHP / Laravel (`apps/api`)

**Tooling:** PHP ≥ 8.3, `declare(strict_types=1)` in every file, Laravel Pint (PSR-12 + Laravel preset), Larastan level 8 (raise, never lower), Pest, `composer audit`.

**Structure & responsibilities**

| Layer | Allowed | Forbidden |
| --- | --- | --- |
| Controller | Receive FormRequest, call one Action, return Resource | Queries, business rules, transactions, `$request->all()` |
| FormRequest | Validation, `authorize()` via Policy | Persistence, side effects |
| Action (`final`, invokable, verb-named: `ActivateMembership`) | Business rules, `DB::transaction`, events | HTTP concerns (`Request`, `response()`) |
| Model | Relations, casts, scopes, accessors, `$fillable` | Workflows, external calls |
| Policy | Record-level authorization | Queries with side effects |
| Resource | Explicit output fields per audience | Business logic, queries (no lazy loads) |
| Job / Listener | Async work; idempotent; `tries`, `backoff`, `afterCommit` | Assumptions about request context |

**Rules**
1. Classes are `final` by default; prefer composition; constructor injection; no facades inside domain Actions where an injected interface is clearer (facades fine in providers/routes/config).
2. Money = integer minor units via `Money` value object. Times = `CarbonImmutable`, UTC; never `now()` in domain logic you want to test — inject `Clock`.
3. Statuses/types are backed enums with transition methods (`MembershipStatus::canTransitionTo`). No magic strings.
4. DTOs (`readonly` classes) cross module boundaries and carry validated input into Actions.
5. `$fillable` explicit on all models; `$guarded = []` banned; `Model::shouldBeStrict()` in non-production (lazy loading, silent discards, missing attributes).
6. Raw SQL banned unless parameterized and commented; `env()` only in `config/*.php`.
7. Cross-module calls only via Actions/DTOs/Events/Contracts (arch test).
8. Authorization on every endpoint — an unauthenticated/unauthorized-by-default posture: routes live in a group with `auth` unless explicitly `public`.
9. Exceptions: domain exceptions extend `DomainException` subclasses mapped to problem+json codes; never catch `Throwable` to hide failure; no `dd/dump/var_dump`.
10. Migrations: one concern each, reversible where possible, never edited after merge, FKs and indexes named per DB doc.
11. Tests: Pest; Arrange-Act-Assert; factories for all models; feature tests hit real MySQL; every endpoint has anonymous / wrong-owner / wrong-permission cases.

## 3. TypeScript / Next.js (`apps/web`, `apps/admin`)

**Read `node_modules/next/dist/docs/` before writing Next code** (repo AGENTS.md: this Next 16 has breaking changes — e.g. `proxy.ts` replaces `middleware.ts`, Cache Components model).

**Tooling:** `strict: true` (+ `noUncheckedIndexedAccess`), ESLint (`eslint-config-next`, existing flat config) + typescript-eslint strict-ish, Prettier via shared `packages/config`, Vitest, Playwright. CI order: `next typegen` → `tsc --noEmit` → `eslint` → tests → `next build`.

**Rules**
1. Server Components by default; add `"use client"` at the smallest leaf that needs state/effects/browser APIs. Never import server-only modules into client files (`import "server-only"`).
2. No `any`; `unknown` + narrowing/validation at boundaries. No non-null `!` without a comment. API types come from `packages/types` (generated) — never hand-copied.
3. All network I/O goes through the typed client in `src/lib/api`. No raw `fetch` in components; no API URLs in JSX.
4. No business rules (eligibility, discount math, status decisions) in the frontend. Display only what the API returns.
5. Never store tokens/PII in `localStorage`/`sessionStorage`. Auth is cookie-based and HttpOnly.
6. `dangerouslySetInnerHTML` banned (exception: our JSON-LD serializer, CMS HTML pre-sanitized by the API). User URLs validated before use in `href`/`src`.
7. Forms: controlled via small hooks; client validation is UX only; map `errors` from problem+json to fields; disable submit while pending; handle 401/403/429 explicitly.
8. Components: PascalCase files, one exported component per file, props typed with `type`, no default props objects recreated per render, colocate in the existing layout (`components/{ui,layout,sections,cards,<domain>}`). Reuse `components/ui/*` before adding new primitives.
9. Styling: Tailwind utilities + design tokens in CSS variables (Tailwind 4 `@theme`); no inline style objects except dynamic values; accessible by default (labels, focus states, contrast ≥ WCAG AA, `prefers-reduced-motion` honored for `motion` animations — heavy effects like `LuxuryParticles`/`CursorSpotlight` must respect it).
10. Images via `next/image` (remote hosts allow-listed in `next.config.ts`); icons via `lucide-react` named imports only.
11. SEO: metadata via the Metadata API; structured data via `JsonLd`; sitemap/robots are generated from API data in `web`.
12. Env access only through the validated `src/env.ts`; `NEXT_PUBLIC_` never carries secrets.
13. Performance: no waterfalls (parallel `Promise.all`), cache with tags, lazy-load heavy client libs (MediaPipe only on the selfie route).

## 4. SQL & data

Follow DATABASE-ARCHITECTURE conventions. Review every migration for: FK + index coverage, nullability intent, charset, destructive operations (need expand/contract), and lock impact on large tables.

## 5. API contract

Follow API-ARCHITECTURE. A PR that changes a `v1` response shape incompatibly is rejected by the OpenAPI diff check.

## 6. Git & review

- Trunk-based with short-lived branches `feat/…`, `fix/…`; `main` protected; squash merge with a conventional title.
- Review checklist (also the PR template): authorization checked? input validated? migration safe? tests added? docs/ADR updated? no secrets/PII in logs? accessibility considered?
- Security-sensitive areas (auth, verification, storage, permissions) need two approvals.

## 7. Definition of done

Code + tests green in CI, lint/type/static analysis clean, authorization cases tested, docs/OpenAPI updated, migration reviewed, feature observable (logs/metrics where relevant), no new warnings.
