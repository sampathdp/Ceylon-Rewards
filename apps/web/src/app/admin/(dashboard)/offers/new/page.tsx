import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { NewOfferView } from "@/admin/views/offers/NewOfferView";

export const metadata: Metadata = { title: "Add offer" };

export default function Page() {
  return (
    <RequirePermission permission="offers.create">
      <NewOfferView />
    </RequirePermission>
  );
}
