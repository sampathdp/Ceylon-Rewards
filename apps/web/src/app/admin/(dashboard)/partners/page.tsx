import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { PartnersView } from "@/admin/views/partners/PartnersView";

export const metadata: Metadata = { title: "Partners" };

export default function Page() {
  return (
    <RequirePermission permission="partners.view">
      <PartnersView />
    </RequirePermission>
  );
}
