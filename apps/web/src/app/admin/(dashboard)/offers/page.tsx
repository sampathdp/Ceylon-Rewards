import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { OffersView } from "@/admin/views/offers/OffersView";

export const metadata: Metadata = { title: "Offers" };

export default function Page() {
  return (
    <RequirePermission permission="offers.view">
      <OffersView />
    </RequirePermission>
  );
}
