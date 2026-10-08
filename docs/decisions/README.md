# Architecture Decision Records

Format: one file per decision, `ADR-NNNN-kebab-title.md`, sections **Status / Context / Decision / Alternatives / Consequences**. ADRs are immutable once Accepted; change = a new ADR that supersedes the old one. Status values: Proposed → Accepted → Superseded.

All ADRs below are **Proposed** (Phase 0) until the owner approves them.

| # | Decision |
| --- | --- |
| [0001](ADR-0001-modular-monolith.md) | Modular monolith, no microservices |
| [0002](ADR-0002-monorepo-layout.md) | Monorepo with npm workspaces; lazy shared packages |
| [0003](ADR-0003-api-versioning-and-format.md) | `/api/v1`, Resources, RFC 9457 errors |
| [0004](ADR-0004-identifiers.md) | BIGINT keys + ULID public ids |
| [0005](ADR-0005-authentication.md) | Separate identities/guards, Sanctum cookie sessions, admin MFA |
| [0006](ADR-0006-authorization.md) | Permissions + policies on admin; ownership policies for customers |
| [0007](ADR-0007-media-storage.md) | Object storage via Flysystem, metadata in DB |
| [0008](ADR-0008-card-credentials.md) | Opaque hashed card credentials; NFC strategy |
| [0009](ADR-0009-web-rendering-and-hosting.md) | Drop static export; Node-hosted Next; staged migration |
| [0010](ADR-0010-audit-and-verification-logs.md) | Separate audit and verification logs; limited JSON exception |
| [0011](ADR-0011-generated-api-types.md) | Shared TS types generated from OpenAPI |
| [0012](ADR-0012-cache-queue-strategy.md) | Redis for cache/session/queue with DB fallback |
| [0013](ADR-0013-selfie-and-biometric-data.md) | Selfie handling: server-authoritative, private, short retention |
| [0014](ADR-0014-toolchain-versions.md) | Toolchain versions and Phase 1 scope decisions |
| [0015](ADR-0015-single-users-table-with-enforced-types.md) | One `users` table; account type enforced by the database (amends 0005, 0006) |
| [0016](ADR-0016-authentication-implementation.md) | Phase 3 auth implementation: surfaces, guards, sessions, RBAC, known gaps |
| [0017](ADR-0017-card-batches-and-assignment.md) | Pre-manufactured card batches, unassigned cards, assignment history (extends 0008) |
