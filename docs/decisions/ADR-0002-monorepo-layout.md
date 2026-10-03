# ADR-0002: Monorepo with npm workspaces; shared packages created lazily

Status: Proposed

## Context
The repo is a single Next.js app at the root using npm and `package-lock.json`. Target has `web`, `admin` (Next) and `api` (Laravel). Blueprint proposes `apps/*`, `packages/{ui,types,config}`.

## Decision
- Keep the proposed `apps/` + `packages/` + `docs/` + `infrastructure/` layout.
- Use **npm workspaces** (`apps/web`, `apps/admin`, `packages/*`). `apps/api` is PHP and sits outside npm (own `composer.json`).
- Move the current root app to `apps/web` with `git mv` (history preserved) in Phase 1; update CI paths, `package.json` name (`@ceylon/web`).
- Create `packages/config` in Phase 1, `packages/types` when the first API endpoint exists (generated, ADR-0011), `packages/ui` only when `admin` needs components `web` already has. No empty placeholder packages.
- No Turborepo/Nx initially; path-filtered GitHub workflows.

## Alternatives
- pnpm + Turborepo: better caching/graph; migration cost with no payoff at two apps. Revisit if CI > ~10 min.
- Separate repos: loses atomic API+client changes and shared generated types.
- Next.js admin inside `web` (route group): less to deploy, but breaks isolation (cookies, CSP, bundle, blast radius) — rejected for security.

## Consequences
+ Atomic cross-app changes, one CI definition, minimal tooling change.
− Tailwind 4 is CSS-first; sharing tokens means a shared CSS file in `packages/config`, not a JS preset.
− Windows dev needs care with symlinks (npm workspaces are fine; Docker bind mounts are slow — run Node apps natively).
