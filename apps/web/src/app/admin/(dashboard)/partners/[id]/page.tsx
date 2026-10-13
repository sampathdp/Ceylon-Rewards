import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { PartnerView } from "@/admin/views/partners/PartnerView";

export const metadata: Metadata = { title: "Partner" };

export function generateStaticParams() {
  return [{ id: "_" }];
}

export default function Page() {
  return (
    <RequirePermission permission="partners.view">
      <PartnerView />
    </RequirePermission>
  );
}
