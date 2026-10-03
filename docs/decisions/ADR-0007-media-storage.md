# ADR-0007: Object storage via Flysystem; metadata in MySQL

Status: Proposed

## Context
Uploads (logos, banners, selfies, agreement PDFs) must not live as DB blobs. Dev is local; production should be S3-compatible (Cloudflare R2 or similar) without code changes.

## Decision
- Two Laravel disks: `public_media` (CDN-served at `media.<domain>`) and `private_media` (no public URL; temporary signed URLs ≤ 5 min).
- `media` table holds disk, key, mime, size, sha256, dimensions, visibility, uploader. Owners reference `media.id` by FK; no polymorphic `mediable`.
- Media module is the only code that writes to disks. Pipeline: validate (content sniffing, size/dimension limits) → re-encode images (strip EXIF) → server-generated key `{ulid}.{ext}` → store → insert metadata in the same unit of work (compensating delete on failure).
- Hard deletion = DB row deleted by a job after object removal; orphan sweeper job reconciles.
- Variants (thumbnails) generated on a queue, stored as their own keys.

## Alternatives
- DB blobs: backup bloat, slow queries — forbidden by blueprint.
- Direct browser-to-bucket presigned uploads: better throughput, but bypasses server-side validation/re-encoding; consider later for large admin uploads with post-upload verification.
- Spatie MediaLibrary: convenient, but its polymorphic model conflicts with our FK-based ownership and normalized schema.

## Consequences
+ Provider-portable; private data protected by default; small DB.
− We own the pipeline (upload validation, orphan cleanup) rather than a package.
