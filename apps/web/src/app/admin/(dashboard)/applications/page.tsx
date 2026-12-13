import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { ApplicationsView } from "@/admin/views/applications/ApplicationsView";

export const metadata: Metadata = { title: "Applications" };
export default function Page() {
  return (
    <RequirePermission permission="applications.view">
      <ApplicationsView />
    </RequirePermission>
  );
}
