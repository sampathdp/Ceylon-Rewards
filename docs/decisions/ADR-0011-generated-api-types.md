# ADR-0011: Shared TypeScript types generated from OpenAPI

Status: Proposed

## Context
Blueprint proposes `packages/types`. Hand-written types drift from the Laravel API; the repo currently defines `Partner`/`Category` by hand around static data.

## Decision
OpenAPI 3.1 is generated from the Laravel code (Scramble or Scribe), committed as `docs/api/openapi.json`, and `packages/types` is produced from it with `openapi-typescript` (never edited manually). CI regenerates and fails on uncommitted drift or breaking `v1` changes. Frontend view-model types that are not API shapes live in each app.

## Alternatives
- Hand-maintained shared types: drift, silent runtime breaks.
- Zod/JSON-schema duplicated on both sides: double maintenance.
- tRPC/GraphQL codegen: not applicable to a Laravel backend.

## Consequences
+ Compile-time contract between API and both frontends.
− API controllers/Resources must be annotatable enough for the generator; adds a CI step.
