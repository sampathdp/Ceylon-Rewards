import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { OrganizationDetailView } from "@/admin/views/organizations/OrganizationDetailView";

export function generateStaticParams() {
  return [{ id: "_" }];
}
export const metadata: Metadata = { title: "Organization" };
export default function Page() {
  return (
    <RequirePermission permission="organizations.view">
      <OrganizationDetailView />
    </RequirePermission>
  );
}
