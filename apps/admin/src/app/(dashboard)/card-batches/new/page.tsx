import type { Metadata } from "next";
import { PageHeader } from "@/components/ui/PageHeader";
import { BatchForm } from "@/features/cards/BatchForm";
import { requirePermission } from "@/lib/auth/session";

export const metadata: Metadata = { title: "Generate card batch" };

/** Mirrors GenerateCardBatch::MAX_QUANTITY in the API, which enforces it. */
const MAX_QUANTITY = 100_000;

export default async function NewCardBatchPage() {
  await requirePermission("cards.batch");

  return (
    <section>
      <PageHeader
        title="Generate card batch"
        description="Creates unassigned physical cards with their QR and NFC addresses."
      />
      <BatchForm maxQuantity={MAX_QUANTITY} />
    </section>
  );
}
