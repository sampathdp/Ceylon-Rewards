import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { NewMembershipView } from "@/admin/views/memberships/NewMembershipView";

export const metadata: Metadata = { title: "Create membership" };

export default function Page() {
  return (
    <RequirePermission permission="memberships.create">
      <NewMembershipView />
    </RequirePermission>
  );
}
