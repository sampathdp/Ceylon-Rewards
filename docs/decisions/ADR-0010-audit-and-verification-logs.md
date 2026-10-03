# ADR-0010: Separate audit and verification logs; narrow JSON exception

Status: Proposed

## Context
Two very different log types: audit (who changed/did what — low volume, long retention, legal value) and verification (every scan — very high volume, shorter retention, analytics). The blueprint also forbids JSON for core relational data.

## Decision
- `audit_logs` and `verification_logs` are separate tables in separate modules with different indexes, retention and DB grants (INSERT/SELECT only for the app user on both).
- Verification writes are queued (`critical`) and never block or fail a scan; reports read from `verification_daily_stats`, not raw rows; monthly partitioning is the planned scale step.
- JSON columns are allowed **only** for `audit_logs.old_values/new_values` (point-in-time snapshots, not queryable business data) and `notification_deliveries.provider_response` (opaque vendor payload). Any other JSON column requires a new ADR.
- Neither log stores raw credentials, selfies or full PII; IPs are HMAC-hashed.

## Alternatives
- One generic activity log (spatie/activitylog): simple, but verification volume would bloat/slow audit queries and retention can't differ.
- Normalized per-entity history tables: precise, but a table per entity is high maintenance; snapshots suffice for audit.

## Consequences
+ Right-sized storage and retention per concern; tamper-resistant grants; scan path stays fast.
− Two writers to maintain; audit before/after must be implemented per Action via a shared `AuditContext`.
