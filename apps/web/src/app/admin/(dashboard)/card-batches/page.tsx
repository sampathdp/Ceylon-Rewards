import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { CardBatchesView } from "@/admin/views/cards/CardBatchesView";

export const metadata: Metadata = { title: "Card batches" };

export default function CardBatchesPage() {
  return (
    <RequirePermission permission="cards.view">
      <CardBatchesView />
    </RequirePermission>
  );
}
