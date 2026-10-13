import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { OfferView } from "@/admin/views/offers/OfferView";

export const metadata: Metadata = { title: "Offer" };

export function generateStaticParams() {
  return [{ id: "_" }];
}

export default function Page() {
  return (
    <RequirePermission permission="offers.view">
      <OfferView />
    </RequirePermission>
  );
}
