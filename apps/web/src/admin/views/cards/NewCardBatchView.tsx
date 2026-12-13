"use client";

import { BackLink } from "@/admin/components/ui/Detail";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { BatchForm } from "@/admin/features/cards/BatchForm";

/** Mirrors GenerateCardBatch::MAX_QUANTITY in the API, which enforces it. */
const MAX_QUANTITY = 100_000;

export function NewCardBatchView() {
  return (
    <section>
      <BackLink href="/card-batches">Card batches</BackLink>
      <PageHeader
        title="Generate card batch"
        description="Creates unassigned physical cards with their QR and NFC addresses."
      />
      <BatchForm maxQuantity={MAX_QUANTITY} />
    </section>
  );
}
