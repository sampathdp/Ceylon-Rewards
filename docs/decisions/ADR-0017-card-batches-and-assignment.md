# ADR-0017: Card batches, unassigned cards and assignment history

Status: Accepted (extends ADR-0008)

## Context
About 1,000 physical QR + NFC cards are manufactured before any customer holds one. The card (physical identity) must exist without a member, be handed to a member later, and survive loss, replacement and transfer without its printed URL ever changing.

## Decision
- Reuse `membership_cards`; do not add a second card table. `membership_id` becomes nullable and a new status `unassigned` is added. The database enforces `status = 'unassigned'` exactly when `membership_id IS NULL`. The spec's `disabled` is the existing `blocked`.
- `card_batches` records a production run (`CR-BATCH-YYYY-NNN`). Generation is one transaction: all cards or none.
- `card_assignments` records every holder of a card (assigned, unassigned, end reason). A generated `open_slot` column plus a unique index allow one open assignment per card. `membership_card_events` and the audit log keep recording lifecycle changes.
- Secrets stay hash-only (ADR-0008). The manufacturer file is therefore a one-time download: generating a batch returns an `export_ticket`; the secrets sit encrypted in the cache for 30 minutes, bound to the generating admin and batch, and the first download deletes them. A lost file means a new batch (nothing is printed yet).
- URL stays `/verify#<token>` (fragment, ADR-0008). QR and NFC use that same URL in the manufacturer file; the `via=nfc` variant is only for the server-side channel log and is not exported.
- Card numbers stay the existing Luhn numbers (not sequential), so numbers cannot be guessed.
- A scan of an unassigned card returns the verdict `unassigned` with no member data. Blocked, lost and replaced cards return `card_invalid`, as before.
- Replacement may use a manufactured UNASSIGNED card; the old card becomes `replaced`, its assignment is closed, the new card's assignment opens, all in one transaction.

## Consequences
+ One card model; existing verification, blocking and replacement keep working.
+ Full holder history without losing rows.
− Secrets cannot be re-exported. Accepted for security.
