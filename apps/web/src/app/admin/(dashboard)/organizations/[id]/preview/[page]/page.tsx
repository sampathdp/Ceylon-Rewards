import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { OrganizationPreviewView } from "@/admin/views/organizations/OrganizationPreviewView";

export function generateStaticParams() {
  return [{ id: "_", page: "_" }];
}
export const metadata: Metadata = { title: "Website preview" };
export default function Page() {
  return (
    <RequirePermission permission="organization-pages.view">
      <OrganizationPreviewView />
    </RequirePermission>
  );
}
