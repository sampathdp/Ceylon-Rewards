import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { AuditLogsView } from "@/admin/views/audit-logs/AuditLogsView";

export const metadata: Metadata = { title: "Audit logs" };

export default function Page() {
  return (
    <RequirePermission permission="audit-logs.view">
      <AuditLogsView />
    </RequirePermission>
  );
}
