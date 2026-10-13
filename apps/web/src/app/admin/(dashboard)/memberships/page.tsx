import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { MembershipsView } from "@/admin/views/memberships/MembershipsView";

export const metadata: Metadata = { title: "Memberships" };

export default function Page() {
  return (
    <RequirePermission permission="memberships.view">
      <MembershipsView />
    </RequirePermission>
  );
}
