import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { NewPartnerView } from "@/admin/views/partners/NewPartnerView";

export const metadata: Metadata = { title: "Add partner" };

export default function Page() {
  return (
    <RequirePermission permission="partners.create">
      <NewPartnerView />
    </RequirePermission>
  );
}
