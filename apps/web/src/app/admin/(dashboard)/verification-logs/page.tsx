import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { VerificationLogsView } from "@/admin/views/verification-logs/VerificationLogsView";

export const metadata: Metadata = { title: "Verification logs" };

export default function Page() {
  return (
    <RequirePermission permission="verification-logs.view">
      <VerificationLogsView />
    </RequirePermission>
  );
}
