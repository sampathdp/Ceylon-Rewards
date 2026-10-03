# ADR-0009: Drop static export for the web app; Node-hosted Next.js; staged migration

Status: Proposed — depends on Open Question Q1 (hosting)

## Context
Today: `STATIC_EXPORT=1` → `output: "export"` → FTPS to Apache shared hosting; API routes are stripped at build and replaced by a PHP file. Static export cannot do `proxy.ts`, dynamic rendering, ISR/tag revalidation, or authenticated server rendering. Shared hosting cannot run Laravel queue workers/Redis reliably or Node.

## Decision
- Target: `apps/web` and `apps/admin` as Node containers (`output: "standalone"`) behind Cloudflare; API as PHP-FPM container; managed or self-run MySQL/Redis; R2 for media.
- Keep static export **only** until the production API exists (Stage A/B in DEPLOYMENT §9), then remove `STATIC_EXPORT`, the `rm -rf src/app/api` CI step, `public/api/selfie-session.php`, and the `.htaccess` rewrite.
- Public pages use server fetch with cache tags; Laravel triggers `revalidateTag` through a signed webhook on content change.

## Alternatives
- Keep static + client-side fetching everywhere: poor SEO for partner pages, no server auth, flash of empty content.
- Static + rebuild on every content change: workable for 50 partners, but slow feedback for admin edits and no server runtime for auth-gated pages.
- Vercel/Cloudflare adapters for Next: valid hosting choice for web/admin; the architecture does not preclude it (API stays on PHP host). Decision deferred to Q1.

## Consequences
+ Full Next feature set, SEO-friendly dynamic pages, tag-based revalidation.
− Requires a server/container runtime and real CI/CD; ops burden increases.
− Interim period maintains two deploy paths; kept short by staging the cut-over.
