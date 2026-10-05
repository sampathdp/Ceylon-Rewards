# ADR-0008: Opaque, hashed card credentials; NFC strategy

Status: Proposed

## Context
Physical cards carry a QR code and optionally an NFC tag. Verification endpoint is public-ish and the main enumeration/cloning target.

## Decision
- Credential = 128-bit CSPRNG token generated at issuance; stored only as `SHA-256(token)` (`cards.credential_hash`, unique) plus a 4-char hint for support. Not derived from card number, customer or membership id.
- The printed `card_number` (Luhn check digit) is a non-secret display/lookup reference and never authenticates a scan.
- QR encodes `https://<domain>/verify#<token>` (URL fragment: never sent to servers, CDNs or logs); the page reads it, POSTs it to `/api/v1/verify` and clears it from history. (Phase 8: the path was renamed from `/v` to `/verify`; the form `/verify/<token>` is accepted for compatibility but exposes the token to server logs.) NFC tag stores the same NDEF URL; tag UID is kept hashed in `card_nfc_tags` as a lookup aid only.
- Lifecycle: block, revoke, replace (old credential invalid immediately). Verification re-checks membership status on every call.
- Hardening path (post-v1): NTAG 424 DNA with per-tap signed counter (SUN) to defeat static cloning; requires card-vendor decision (Open Question for procurement).

## Alternatives
- Encode card/member id in QR: enumerable, IDOR-prone.
- Signed JWT in QR: not revocable without server lookup anyway, longer QR.
- Rotating TOTP-style QR (app-based): excellent anti-screenshot, but needs a customer app; not for printed cards.

## Consequences
+ Database leak does not leak usable credentials; enumeration infeasible; revocation instant.
− Lost credential cannot be re-displayed: replacement requires issuing a new card (acceptable for physical cards; digital card view uses a freshly issued digital credential, decided in Cards phase).
− Static NFC/QR can be copied until DNA-class tags are adopted (risk accepted, logged).

## Update (Phase 6): the digital card
Decided: the digital card is the membership's single ACTIVE card. `POST /me/card/qr` issues a new credential for it (creating the card row on first use) and returns the QR payload once; the previous credential stops working. Showing a QR therefore retires every earlier QR for that card, including a printed one. It is refused while the membership is not active and in term, and while staff have blocked, lost-marked or not yet activated the card. Every issue or rotation is a `membership_card_events` row. The verification endpoint (`POST /verify`) and the `/v` landing page that reads the token from the URL fragment are not built yet.

## Update (Phase 8): card kinds and the verification endpoint
A membership holds at most one ACTIVE card per kind (`physical`, `digital`), each with its own secret, so re-issuing the digital QR no longer retires a printed card. `POST /api/v1/verify` is built (public, stateless, rate limited, five uniform verdicts) and is reviewed in [VERIFICATION-SECURITY-REVIEW](../security/VERIFICATION-SECURITY-REVIEW.md). Verification also checks that the customer account is in good standing.
