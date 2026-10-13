import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { CardView } from "@/admin/views/cards/CardView";

export const metadata: Metadata = { title: "Card" };

/** Static export builds one placeholder page; the host serves it for every card id. */
export function generateStaticParams() {
  return [{ id: "_" }];
}

export default function CardPage() {
  return (
    <RequirePermission permission="cards.view">
      <CardView />
    </RequirePermission>
  );
}
