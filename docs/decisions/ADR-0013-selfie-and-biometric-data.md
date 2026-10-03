# ADR-0013: Selfie handling — server-authoritative, private, short retention

Status: Proposed — depends on Open Question Q5 (purpose of the selfie)

## Context
Existing flow: laptop gets an anonymous token, phone uploads a base64 JPEG, face presence is checked client-side with MediaPipe (WASM + models in `public/mediapipe`). Sessions live in memory (Node) or temp files (PHP), unauthenticated, unlimited, not tied to any customer. A face image is sensitive personal data (PDPA).

## Decision
- The hand-off becomes an authenticated, short-lived **upload ticket** created by the logged-in/registering customer (`POST /me/photo-tickets` → single-use token, ≤ 10 min, hashed at rest, bound to `customer_id`). The phone redeems it to upload exactly one image; the laptop polls the ticket status, not the image bytes.
- Upload goes multipart to the Media pipeline (`private_media`), not base64 in JSON; re-encoded, size/dimension limited, rate limited (SECURITY §5–6).
- Client-side MediaPipe check stays as **UX guidance only** (framing, lighting). The backend never trusts it; approval is an explicit admin/automated review state (`customer_photos.status`).
- MediaPipe assets continue to be self-hosted (no third-party CDN); lazy-loaded only on the selfie route; CSP/`Permissions-Policy` scoped to that route.
- Retention: rejected photos purged after 30 days; approved photos kept while the membership is active + 90 days; erasure request deletes immediately. Versioned consent captured before capture.
- No face embeddings/templates are stored. If server-side matching is ever needed, a new ADR and DPIA are required.

## Alternatives
- Keep anonymous token hand-off: abusable storage/DoS vector, no ownership.
- Third-party face verification SaaS: cost + cross-border biometric transfer; defer.
- Drop selfies: simplest, if Q5 shows no real need.

## Consequences
+ Photos are owned, auditable, private and expire; no unauthenticated write endpoint.
− Registration flow must authenticate (at least email-verified draft account) before the phone step; UX design to be handled in the Identity phase.
