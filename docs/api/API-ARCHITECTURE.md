# Ceylon Rewards — API Architecture

Status: Phase 0 proposal. Laravel REST API, versioned under `/api/v1`. No unversioned routes exist except infrastructure (`/up` health, `/sanctum/csrf-cookie`).

---

## 1. Surfaces and URL layout

Host `api.<domain>`. One Laravel app, route groups by audience (each in its module's `routes.php`):

| Prefix | Audience | Auth |
| --- | --- | --- |
| `/api/v1/public/*` | Anonymous visitors (directory, offers, banners, CMS, plans, categories, districts) | none, cacheable |
| `/api/v1/auth/*` | Customer register/login/logout/password/verification | none → `customer` session |
| `/api/v1/me/*` | Authenticated customer (profile, membership, card, photo) | `auth:customer` |
| `/api/v1/verify` | Card verification (scan landing, later partner devices) | none (v1), `partner` later; heavily limited |
| `/api/v1/admin/auth/*` | Admin login, MFA, logout | none → `admin` session |
| `/api/v1/admin/*` | Admin management of every domain | `auth:admin` + permission |
| `/api/v1/partner/*` | **Reserved** (partner staff) | `auth:partner` |

Rules: nouns, plural, kebab-case paths, `{publicId}` (ULID) or `{slug}` for public resources — **never numeric ids**. Actions that are not CRUD are sub-resources with verbs as POST (`POST /admin/cards/{id}/block`, `…/replace`). Nesting max one level.

Representative endpoints (illustrative; contracts are defined per phase):

```
GET  /api/v1/public/partners?filter[category]=dining&filter[district]=colombo&q=spa&sort=-featured,name&page=1&per_page=24
GET  /api/v1/public/partners/{slug}
GET  /api/v1/public/offers   /categories   /banners?placement=home_hero   /pages/{slug}   /membership-plans
POST /api/v1/auth/register   /login   /logout   /forgot-password   /reset-password
GET  /api/v1/me   PATCH /me   GET /me/membership   GET /me/card   POST /me/photo
POST /api/v1/verify
GET|POST|PATCH|DELETE /api/v1/admin/partners[/{id}]   (…and every other resource)
GET  /api/v1/admin/verification-logs?cursor=…   GET /admin/reports/…
```

## 2. Versioning & lifecycle

- Major version in the path. Within `v1`: additive changes only (new fields/endpoints/optional params). Removing/renaming/retyping → `v2`.
- `Deprecation` and `Sunset` headers + changelog entry (`docs/api/CHANGELOG.md`) for deprecated endpoints; support the previous major ≥ 6 months.
- OpenAPI 3.1 spec generated from code (Scramble or Scribe) → committed as `docs/api/openapi.json`; CI diff blocks breaking changes in `v1`; `packages/types` generated from it with `openapi-typescript` (ADR-0011).

## 3. Request conventions

- JSON in/out (`Accept: application/json` enforced via middleware, `Content-Type: application/json`; multipart only for uploads). UTF-8.
- Field names `snake_case`. Dates ISO-8601 UTC with `Z` (`2026-10-03T14:30:00Z`); date-only as `YYYY-MM-DD`. Money as `{ "amount": 150000, "currency": "LKR" }` (minor units). Booleans are booleans; nulls explicit.
- Validation exclusively in FormRequests. Writes use `POST` (create), `PATCH` (partial), `PUT` only for full replacement of idempotent singleton resources, `DELETE`.
- **Idempotency:** `Idempotency-Key` header supported on POSTs that create money-/state-significant records (registration, membership create/activate, card issue/replace, future payments). Stored 24 h keyed by (actor, key, route, body hash).
- **Concurrency:** admin updates send `If-Match` (ETag from `updated_at`/version) → `412` on stale edit.
- Request id: accept `X-Request-Id` (validated) or generate; returned on every response and in logs.

## 4. Response conventions

Every JSON body carries a `success` flag first (Phase 4; added by the `WrapSuccessEnvelope` middleware, so controllers never repeat it): `true` with `data` on success, `false` on every problem response. Exact contracts and endpoint list: [ENDPOINTS.md](ENDPOINTS.md).

Success (single): HTTP 200/201 (+`Location` on 201)

```json
{ "success": true, "data": { "id": "01J9ZK...", "type": "partner", "name": "…", "slug": "…", "...": "…" } }
```

Success (collection):

```json
{
  "success": true,
  "data": [ { "...": "..." } ],
  "links": { "first": "…", "last": "…", "prev": null, "next": "…" },
  "meta": { "current_page": 1, "per_page": 24, "total": 52, "last_page": 3 }
}
```

Cursor collections (logs): `meta: { "per_page": 100, "next_cursor": "…", "prev_cursor": null }`, no `total`.

`204 No Content` for deletes/logout. Resources are always wrapped in `data`; Laravel `JsonResource::withoutWrapping()` is **not** used.

Errors — **RFC 9457 `application/problem+json`**, one shape for every error, produced by a single exception handler:

```json
{
  "success": false,
  "type": "https://api.ceylonrewards.lk/problems/validation-failed",
  "title": "Validation failed",
  "status": 422,
  "detail": "One or more fields are invalid.",
  "code": "validation_failed",
  "request_id": "01J9…",
  "errors": { "email": ["The email has already been taken."] }
}
```

| Status | `code` examples | When |
| --- | --- | --- |
| 400 | `bad_request`, `malformed_json` | unparseable input |
| 401 | `unauthenticated` | missing/expired session |
| 403 | `forbidden`, `mfa_required`, `reauth_required` | known identity lacks permission |
| 404 | `not_found` | missing **or not visible** to caller (no existence leak) |
| 409 | `conflict`, `already_active_membership` | state conflict |
| 412 | `precondition_failed` | stale `If-Match` |
| 415 | `unsupported_media_type` | |
| 422 | `validation_failed` | field errors |
| 429 | `rate_limited` | + `Retry-After` |
| 5xx | `server_error` | generic message, `request_id` only |

`code` values are a stable, documented enum (clients branch on `code`, not `title`/`detail`). Verification responses are the one place with deliberately uniform shape (SECURITY §7).

## 5. Resources, serialization, filtering

- **API Resources only** (`App\Modules\*\Http\Resources`); never return a Model/array directly. Explicit field list per audience (`PartnerPublicResource` vs `PartnerAdminResource`) — public resources omit contacts, internal notes, agreement data, bigint ids.
- Relations appear only via `whenLoaded`; clients request them with `?include=locations,offers` (allow-listed per resource, prevents N+1 and over-fetching).
- Filtering `filter[field]=value`, sorting `sort=-created_at,name` (leading `-` = desc), search `q`. All filter/sort keys are allow-listed per endpoint (spatie/laravel-query-builder or an in-house `QueryFilters`). Unknown keys → 400/422.
- **Pagination mandatory** on every collection: default `per_page=24`, max 50 (admin: max 100); logs/exports use cursor pagination.
- Partial responses are not supported in v1 (YAGNI).

## 6. Caching

- Public GETs: `Cache-Control: public, max-age=60, s-maxage=300, stale-while-revalidate=600` + `ETag`; Cloudflare caches; Laravel also caches heavy queries in Redis with explicit invalidation on the owning Action (`PartnerUpdated` event).
- Admin edits that affect public pages call the web app's signed revalidation endpoint (`POST /api/revalidate`, HMAC header) through a queued listener.
- Authenticated and verification endpoints: `Cache-Control: no-store`.

## 7. Auth on the wire

Cookie sessions for first-party SPAs: `GET /sanctum/csrf-cookie` → then `X-XSRF-TOKEN` header on writes. CORS: exact-origin allow-list from env (`web`, `admin`), `Access-Control-Allow-Credentials: true`, methods/headers minimal. Token auth (`Authorization: Bearer`) reserved for future clients; scoped by Sanctum abilities. See SECURITY §2–3.

## 8. Implementation pattern (per endpoint)

```
Route → Middleware(auth, throttle, permission)
      → FormRequest (validate + authorize via Policy)
      → Controller (thin, one line of orchestration)
      → Action (transaction, domain rules, events)  → Model(s)
      → API Resource (serialize)  → Response
Errors thrown as domain exceptions → global handler → problem+json
```

Example skeleton (shape only):

```php
final class UpdatePartnerController
{
    public function __invoke(UpdatePartnerRequest $request, Partner $partner, UpdatePartner $action): PartnerAdminResource
    {
        return new PartnerAdminResource($action($partner, $request->toData()));
    }
}
```

Route-model binding resolves by `public_id` (`getRouteKeyName()`), and **bindings are scoped** where ownership applies (`/me/...` resolves through the authenticated customer).

## 9. Health, docs, observability

- `/up` (liveness, no deps) and `/api/v1/health` (readiness: DB, Redis, storage; admin-network only).
- Interactive docs (Scramble UI) enabled in local/staging only.
- Every response carries `X-Request-Id`; structured access log includes route name, status, duration, actor type/id (never bodies).

## 10. Frontend consumption

- `apps/*/src/lib/api/client.ts`: typed wrapper over `fetch`, generic over generated paths; handles CSRF cookie bootstrap, `credentials: "include"` for authed calls, problem+json → `ApiError { status, code, errors, requestId }`.
- Server Components call the API with Next caching tags (`partners`, `offers`, `banners`); mutations in admin call revalidation via Laravel (not from the browser).
- Zod (or generated validators) used for **UX only**; the API is authoritative.
