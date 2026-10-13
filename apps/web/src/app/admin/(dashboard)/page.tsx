import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { DashboardView } from "@/admin/views/dashboard/DashboardView";

export const metadata: Metadata = { title: "Dashboard" };

export default function DashboardPage() {
  return (
    <RequirePermission permission="dashboard.view">
      <DashboardView />
    </RequirePermission>
  );
}
