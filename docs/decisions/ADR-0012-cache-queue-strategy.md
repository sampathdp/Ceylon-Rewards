# ADR-0012: Redis for cache/session/queue/limits, with database fallback

Status: Proposed

## Context
Blueprint: Redis available; shared hosting may not offer it. Verification volume, rate limiting and mail need queues and fast counters.

## Decision
- Production: Redis for cache, sessions, rate limiters, queues (Horizon). Logical DB/prefix per concern.
- Fallbacks supported by config only: `database` cache/session/queue, `sync` queue in dev/tests. No code may assume Redis-only features except in a Redis-specific adapter.
- Queues are named by kind of work (Phase 4, `App\Shared\Queue\Queues`): `mail`, `notifications`, `default`, `media`, `reports`, run in that priority order, so a long report can never delay a password-reset email. This replaces the earlier `critical` / `default` / `low` split. Jobs idempotent, with `tries`, `backoff`, `afterCommit`; failed-job alerting.
- Cache: explicit TTL, invalidation in the owning Action; never cache authorization decisions across requests; verification path caches nothing longer than 10 s.
- Scheduler: single instance; job locking (`onOneServer`, `withoutOverlapping`).

## Alternatives
- DB-only everything: fine at 50 partners, becomes the bottleneck for limiters/sessions at scale.
- SQS/RabbitMQ: unnecessary operational surface now.

## Consequences
+ Cheap scale headroom; works on a minimal host via fallbacks.
− Redis becomes a critical dependency in prod (monitor, persistence for queues enabled — AOF).
