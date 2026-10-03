# ADR-0004: BIGINT primary keys + ULID public identifiers

Status: Proposed

## Context
IDOR/BOLA and token enumeration are explicit threats. Sequential ids in URLs leak counts and make guessing trivial. Random primary keys (UUIDv4) fragment InnoDB clustered indexes.

## Decision
Every externally addressable table has `id BIGINT UNSIGNED AUTO_INCREMENT` (internal, FK target) and `public_id CHAR(26)` ULID (`UNIQUE`, sortable, used in URLs/API). Public content also has a unique `slug`. Internal ids never appear in API responses, logs shown to users or URLs. Route binding uses `public_id`. Authorization is still enforced by policies — ULIDs are obscurity *in addition to*, never instead of, access control.

## Alternatives
- UUIDv7 primary key: good locality, but 16-byte keys in every secondary index/FK; ULID public column keeps FKs narrow.
- Auto-increment only + hashids: reversible obfuscation, not a real identifier.
- Pure UUIDv4 PKs: index fragmentation on write-heavy `verification_logs`.

## Consequences
+ Enumeration-resistant ids, compact FKs, time-sortable public ids.
− One extra unique index per table; a `HasPublicId` trait must be used consistently (arch test checks it).
