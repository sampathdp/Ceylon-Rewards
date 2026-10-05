# Card verification (QR + NFC): security review

Status: reviewed at the end of Phase 8. Scope: `POST /api/v1/verify`, `GET /api/v1/verify/photo/{media}`, the
card credential lifecycle (issue, rotate, block, lose, replace), the website page `/verify`, and the logging
around them. Related: [ADR-0008](../decisions/ADR-0008-card-credentials.md), [SECURITY-ARCHITECTURE](SECURITY-ARCHITECTURE.md).

## 1. How it works

```
QR / NFC  ->  https://<site>/verify#<token>        (token in the URL fragment: never sent to any server)
                │  page JS reads the token, removes it from the address bar and history
                ▼
          POST /api/v1/verify  {token, via}        (token in the request BODY only; no cookies; never cached)
                │  rate limit -> invalid-token lockout -> well-formed? -> card by SHA-256(token)
                │  -> card status -> account standing -> membership status -> term (from the clock)
                ▼
          one of five verdicts, identical envelope; member details only for ACTIVE
```

- The credential is 128 random bits from `random_bytes`, hex-encoded. Nothing about the card, member, email, phone,
  status or membership is in it or in the QR. Only `SHA-256(token)` is stored; the token is shown **once** (to the
  member for a digital card, to staff for a physical card) and can never be displayed again.
- A membership may hold one active **physical** and one active **digital** card, each with its own secret
  (migration `2026_10_05_000100`). Showing a digital QR no longer affects a printed card.
- The software does not manufacture or encode cards. It returns the QR and NFC addresses once; whoever prints the card or
  programs the NFC tag uses them.

## 2. Verdicts and what each reveals

| Verdict | Headline | Meaning | Reveals |
| --- | --- | --- | --- |
| `active` | ACTIVE | card active, account in good standing, membership active and inside its term | name, photo link (2 min), membership number, expiry |
| `expired` | MEMBERSHIP EXPIRED | term ended (clock decides, even if the expiry job has not run) | nothing |
| `suspended` | MEMBERSHIP SUSPENDED | membership suspended, or the customer account suspended | nothing |
| `card_invalid` | CARD INVALID | card blocked, lost, replaced, or not yet activated | nothing |
| `invalid` | VERIFICATION INVALID | unknown or malformed token; pending, cancelled or not-yet-started membership; erased account | nothing |

Headlines are produced by the server; the page shows them as received. A network failure or rate limit is shown as
"COULD NOT CHECK" / "TOO MANY ATTEMPTS", never as a verdict, so an outage cannot be mistaken for an invalid card.

## 3. Threats and controls

| Threat | Control | Residual risk | Tests |
| --- | --- | --- | --- |
| Token guessing | 128-bit random token (2^128 space); hashed lookup; per-client lockout after 10 wrong tokens in 10 min (`security.rate_limits.card_verify`) | none practical | `test_repeated_wrong_tokens_lock_the_client_out…`, `test_every_new_credential_is_unique…` |
| Token enumeration | unknown and malformed tokens get byte-identical answers (200, `invalid`); malformed is not a 422; the photo endpoint answers 403 to every unsigned request whether or not the id exists | a token holder can tell "blocked" from "unknown" (by design: the spec's CARD INVALID vs VERIFICATION INVALID) | `test_unknown_malformed_and_hostile_tokens_all_get_the_same_answer`, `test_photo_links_do_not_reveal…` |
| Brute force / flooding | `throttle:api` + 30/min and 600/h per client; lockout; lockout logged once per minute, so an attacker cannot flood the log table | distributed floods need the edge (Cloudflare) | `test_the_request_rate_limit_applies_even_to_valid_cards`, `test_a_lockout_is_logged_once…` |
| Rate-limit bypass by spoofed `X-Forwarded-For` | proxy headers are honoured only from `TRUSTED_PROXIES` | **deployment requirement** (section 5) | `test_a_client_cannot_dodge_the_lockout_by_spoofing_forwarded_headers` |
| Real cards locked out by normal use | only unknown/malformed tokens count toward the lockout; valid, expired, suspended and blocked cards never do | a shared NAT with many mistaken scans could lock itself for 10 min | `test_real_cards_in_normal_use_never_trigger_the_guessing_lockout` |
| Blocked, lost, replaced cards | status read from the database on every scan; effective on the very next scan; replacement is one transaction, the old secret is dead at once | none | `test_blocking_takes_effect…`, `test_replacing_retires_the_old_secret…` |
| Expired / suspended member passes | decided from the clock and the database; boundary is exact (end instant = expired); suspended or erased **customer accounts** also fail | none | `test_status_changes_are_effective_immediately`, `test_a_suspended_or_erased_customer_account…` |
| Data exposure | non-ACTIVE verdicts carry no member data; ACTIVE carries exactly name, photo, number, expiry; no email, phone, address, DOB, ids, card number, plan, price, history; asserted on the raw body | the holder of a valid token sees the name and photo (the point of the feature) | `assertNoMemberData` on every verdict, `test_a_valid_active_card_shows_exactly…` |
| Photo leak | private disk; reachable only through a 2-minute signed link; only the **current** profile photo of a customer; replaced/removed photos stop working at once; `no-store`, `nosniff` | a link can be shared for 2 minutes | `test_photo_links_cannot_be_forged…`, `test_only_current_profile_photos_are_reachable…` |
| Token in logs | token is in the fragment (not sent), then in a POST body (not logged); the API access log records route pattern only; audit and verification logs never store it or the raw IP (keyed hash) | the **path form** `/verify/<token>` reaches web-server logs (section 4) | `test_every_attempt_is_logged_with_minimal_metadata_and_no_secrets`, audit assertions in `CardAdminApiTest` |
| Credential theft at rest | only SHA-256 stored; `credential_hash` hidden from serialisation; admin screens show a 4-character hint at most | an attacker with DB **and** a printed card cannot derive more than they hold | `test_the_stored_credential_is_only_a_hash` |
| Cloning / screenshot of a static QR or NFC tag | digital QR can be re-issued by the member (retires the old one); physical cards can be blocked or replaced | **accepted** (ADR-0008): a static credential can be copied until NTAG 424 DNA tags are adopted | n/a |
| Privilege escalation | all card management is admin-only behind `cards.view/block/replace`; customers have no route that changes a card or membership status; customers can never revive a staff-blocked, lost or unactivated digital card | none | `CardAdminApiTest::test_card_endpoints_require_the_right_abilities`, `CustomerPortalTest` |
| IDOR | no verification or customer endpoint takes a card/membership id from the caller; admin ids are public ULIDs behind abilities | none | `CustomerPortalTest`, `CardAdminApiTest` |
| Log table failure turning into an outage | a failed log write is reported but the verdict is still returned (ADR-0010) | an attacker who can break logging gains unlogged scans | `test_a_failing_log_table_never_changes_or_blocks_the_verdict` |
| Unbounded log growth | `verification:prune` daily, 180 days by default (`VERIFICATION_LOG_RETENTION_DAYS`) | rows are still written synchronously (queueing is the planned scale step) | `test_old_verification_logs_are_pruned…` |
| Clickjacking, content sniffing, referrer leaks | `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, and `no-referrer` on the verify page | none | `HeadersCorsAndConfigurationTest` |
| CSRF | the endpoint is stateless (no cookies, no session), so there is nothing to forge; CORS allows only the website origin | none | `test_responses_are_never_cached_and_start_no_session` |

## 4. Findings made during the review (all fixed)

1. **Account standing was ignored.** A suspended or anonymised customer with a membership still marked active would
   have passed verification. Verification now checks the customer account first (`suspended` or `invalid`).
2. **Unsigned photo requests were an id oracle.** Route-model binding ran before the signature check, so an unknown media
   id gave 404 and a known one 403. The lookup now happens after the signature check; both answer 403.
3. **A logging failure could fail a scan.** The log write is now isolated; the verdict is returned regardless.
4. **No retention for verification logs** despite ADR-0010. Added `verification:prune` (scheduled daily).
5. **One active card per membership** meant showing the digital QR silently killed a printed card. Cards now have a
   `kind`; the uniqueness rule is per kind.
6. **Path-form token exposure.** The spec's `/verify/{token}` example puts the secret in the URL path, where web-server
   access logs, CDNs and proxies can record it. The **canonical** address is the fragment form (`/verify#token`), and
   QR/NFC addresses are issued in that form. The path form is still accepted for tags written by other tools, but is
   never read on the server, is removed from the address bar immediately, and should be avoided.

## 5. Deployment requirements (not enforced by code)

- **Set `TRUSTED_PROXIES`** to the load balancer / Cloudflare ranges. Left empty, every client behind the proxy shares
  one address, so a single scanner can lock out all partners; set to `*`, a client can spoof its address and bypass limits.
- Terminate TLS in front of the API and web app (HSTS is already sent by the website).
- Do not log request bodies or full URLs of `/verify/*` paths at the web server or CDN.
- Keep Cloudflare (or equivalent) rate limiting in front for distributed floods; the in-app limits are per client address.
- `VERIFICATION_LOG_RETENTION_DAYS` is an operational and privacy decision (what do analytics need, and for how long?).

## 6. Not covered / follow-ups

- Partner-side authentication (`/partner/*`) is not built; v1 verification is anonymous, as designed. A scan therefore
  cannot be attributed to a partner or location (`verification_logs.partner_id` stays empty).
- Queue-based log writes and `verification_daily_stats` (ADR-0010) are not built.
- No NFC tag UID binding or signed tap counters (post-v1 hardening in ADR-0008).
- Verification volume metrics and alerting on lockout spikes are not built.
