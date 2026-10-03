# ADR-0001: Modular monolith, no microservices

Status: Proposed

## Context
50+ partners at launch, growth to thousands; small team; one database with strong transactional needs (membership → card → verification). Blueprint forbids microservices.

## Decision
One Laravel application organized by domain modules (`app/Modules/<Module>`), one MySQL database, one deployable for API + workers + scheduler (same image, different commands). Module boundaries are enforced by architecture tests, cross-module communication via Actions/DTOs/Events.

## Alternatives
- Layered Laravel (`app/Http`, `app/Models` flat): fastest start, but domains blur and extraction later is a rewrite.
- Microservices: operational cost (deploys, tracing, distributed transactions) with no current scaling need.
- Laravel packages per module (internal composer packages): stronger isolation, heavier tooling; revisit if teams multiply.

## Consequences
+ Simple deploys, ACID transactions across domains, cheap refactors.
+ A module with real scaling pressure (Verification) can be extracted later behind its existing contract.
− Discipline is needed; arch tests are mandatory, not optional.
