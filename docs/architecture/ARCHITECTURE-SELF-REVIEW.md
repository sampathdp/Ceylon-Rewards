# Phase 0 — Architecture Self-Review

Reviewed against the blueprint's principles. Verdicts are my own assessment; the owner must still approve.

## 1. Checklist against the blueprint

| Requirement | Verdict | Where |
| --- | --- | --- |
| Inspect repo, files, tech, conflicts | Done | ARCHITECTURE §1 |
| Modular monolith, no microservices | Done | ADR-0001 |
| Next.js/TS/App Router/Tailwind/motion/Lucide; Laravel; MySQL | Honored | ARCHITECTURE §2–4 |
| Redis, queues, object storage, Cloudflare, Docker, CI/CD | Designed; hosting unresolved | DEPLOYMENT, Q1 |
| Auth separate from authorization; roles | Done | SECURITY §2–3, ADR-0005/0006 |
| `/api/v1`, Form Requests, Resources, Policies, Actions, transactions | Done | API doc, CODING-STANDARDS |
| Normalized DB, FKs, uniques, indexes, UTC, soft deletes only where apt, no JSON core data | Done; two named JSON exceptions | DB doc §1–2, ADR-0010 |
| Files not in MySQL | Done | ADR-0007 |
| Security threat list (SQLi, XSS, CSRF, IDOR, mass assignment, brute force, uploads, token enumeration, sessions, escalation, leakage) | Each has a control | SECURITY §2–10 |
| Docs set + ADR structure | Done | `docs/**` |
| No feature implementation, no auto-advance to Phase 1 | Honored — only markdown written, no code/config/deps changed | — |

## 2. Where I deviated from the blueprint (and why)

1. `packages/ui`, `packages/types`, `apps/admin` are created lazily, not now (YAGNI) — ADR-0002.
2. npm workspaces instead of a build orchestrator — ADR-0002.
3. Two small JSON-column exceptions (audit snapshots, vendor payload) — ADR-0010.
4. Admin is a separate Next app (as blueprint) but I explicitly rejected folding it into `web`, for cookie/CSP isolation.

## 3. Weaknesses and risks I found in my own design

| # | Issue | Severity | Mitigation / action |
| --- | --- | --- | --- |
| 1 | **Hosting is unresolved.** Everything beyond the static site assumes a server runtime the current shared host likely lacks. Docs are conditional on Q1. | High | Owner decision before Phase 1. |
| 2 | **Cookie auth needs one registrable domain** (`.com` in `site.ts` vs `.lk` in the contact email). Wrong domain choice breaks auth config. | High | Q2; BFF alternative recorded in ADR-0005. |
| 3 | **Two surfaces, one API host, one session store.** Distinct cookie names/lifetimes per route group need per-group session config in Laravel — doable but easy to misconfigure. | Medium | Feature tests assert a customer cookie cannot reach `/admin/*` and vice versa. |
| 4 | **Public verify leaks a little personal data** (first name + masked surname) to anyone holding a valid token. Convenient for staff, but a stolen/photographed card reveals a name. | Medium | Make the name field configurable/consent-gated; confirm with Q3; partner login removes the issue. |
| 5 | **Static NFC/QR credentials are cloneable/shareable.** Accepted for v1, documented. | Medium | NTAG 424 DNA path (ADR-0008); anomaly alerts. |
| 6 | **Over-documentation risk:** reserved items (`partner_users`, partitioning, `verification_daily_stats`, Meilisearch, Horizon) could tempt premature build. | Low | Each is labelled "reserved/later"; Phase plans must justify inclusion. |
| 7 | **`active_slot` generated-column trick** for one-active-membership relies on MySQL NULL-unique semantics; unusual to some devs. | Low | Documented + test; depends on Q4 answer. |
| 8 | **Laravel/PHP/Node versions not pinned here.** I could not verify the current Laravel major (no Composer in this environment; local PHP is 8.5). Stating a number from memory would risk being wrong. | Low | Pin in Phase 1 via `composer create-project` output and record in an ADR. |
| 9 | **Existing CI deploys over FTPS with TLS verification disabled.** Pre-existing exposure, not introduced here. | Medium | Replace in Stage B/C (SECURITY §9). Not changed in Phase 0. |
| 10 | **Selfie flow is incompatible with "backend authoritative"** today (anonymous hand-off, client-side check). | Medium | Redesigned in ADR-0013; needs Q5. |
| 11 | I read only the parts of the bundled Next 16 docs needed for architecture claims (deploy options, `proxy.ts`, Cache Components). Detailed APIs (e.g. tag revalidation signatures) must be re-read before Phase 1 coding, per AGENTS.md. | Low | Called out in CODING-STANDARDS §3. |
| 12 | Performance targets and rate limits are starting guesses, not measured. | Low | k6 + tuning before launch. |

## 4. Scale and simplicity check

- 50 partners: one VM + compose is enough; nothing here forces more.
- Thousands of partners / large verification volume: indexes, cache, queued log writes, daily aggregates, partitioning, read replica are all config-level or additive steps, not rewrites.
- Complexity budget: three deployables, one DB, one cache/queue store. No service mesh, no event bus, no search engine, no CQRS.

## 5. Decisions needed from the owner (blocking Phase 1)

Q1 hosting · Q2 domain · Q3 partner-staff model · Q4 membership rules · Q5 selfie purpose · Q6 languages (see ARCHITECTURE §11).

## 6. Proposed Phase 1 (not started)

Monorepo scaffold (`git mv` to `apps/web`, workspaces, shared config), Laravel skeleton with module layout + architecture tests + problem+json handler + health endpoints, docker-compose, CI workflows, `.env.example` files. No domain features.

**Stopping here. Phase 1 will not begin without your approval.**
