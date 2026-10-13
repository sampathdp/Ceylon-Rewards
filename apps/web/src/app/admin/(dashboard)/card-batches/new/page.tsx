import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { NewCardBatchView } from "@/admin/views/cards/NewCardBatchView";

export const metadata: Metadata = { title: "Generate card batch" };

export default function NewCardBatchPage() {
  return (
    <RequirePermission permission="cards.batch">
      <NewCardBatchView />
    </RequirePermission>
  );
}
