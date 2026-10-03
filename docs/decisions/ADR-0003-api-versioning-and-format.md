# ADR-0003: `/api/v1`, API Resources, RFC 9457 errors

Status: Proposed

## Context
Blueprint requires a versioned API and consistent responses. Future clients (mobile, partner devices) will outlive the first web release.

## Decision
- URL-path major versioning (`/api/v1`); additive-only inside a major; Deprecation/Sunset headers for retirement.
- Success envelope `{ data, links?, meta? }` via API Resources (never raw models).
- Errors as `application/problem+json` (RFC 9457) with a stable machine `code`, `request_id`, and `errors` for validation.
- Audience-specific route groups (`public`, `me`, `admin`, later `partner`) and audience-specific Resources.
- OpenAPI generated from code and diffed in CI.

## Alternatives
- Header/media-type versioning: cleaner URLs, worse cacheability/debuggability and harder for Cloudflare rules.
- Laravel default error JSON (`message`, `errors`): inconsistent across 4xx/5xx; no stable codes.
- JSON:API or GraphQL: heavy for this surface; revisit only if clients need flexible querying.

## Consequences
+ Predictable client error handling; contract testing; safe evolution.
− Custom exception handler to maintain; Resource boilerplate per audience.
