import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { OrganizationWebsitesView } from "@/admin/views/organizations/OrganizationWebsitesView";

export const metadata: Metadata = { title: "Organization websites" };
export default function Page() {
  return (
    <RequirePermission permission="organization-websites.view">
      <OrganizationWebsitesView />
    </RequirePermission>
  );
}
