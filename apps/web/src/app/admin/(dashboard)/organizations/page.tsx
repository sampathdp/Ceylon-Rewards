import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { OrganizationsView } from "@/admin/views/organizations/OrganizationsView";

export const metadata: Metadata = { title: "Organizations" };
export default function Page() {
  return (
    <RequirePermission permission="organizations.view">
      <OrganizationsView />
    </RequirePermission>
  );
}
