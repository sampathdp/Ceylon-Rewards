import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { RolesView } from "@/admin/views/admin-users/RolesView";

export const metadata: Metadata = { title: "Roles" };

export default function Page() {
  return (
    <RequirePermission permission="users.view">
      <RolesView />
    </RequirePermission>
  );
}
