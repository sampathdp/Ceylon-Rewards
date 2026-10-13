import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { CardsView } from "@/admin/views/cards/CardsView";

export const metadata: Metadata = { title: "Cards" };

export default function CardsPage() {
  return (
    <RequirePermission permission="cards.view">
      <CardsView />
    </RequirePermission>
  );
}
