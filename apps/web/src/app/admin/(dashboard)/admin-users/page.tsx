import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { AdminUsersView } from "@/admin/views/admin-users/AdminUsersView";

export const metadata: Metadata = { title: "Admin users" };

export default function Page() {
  return (
    <RequirePermission permission="users.view">
      <AdminUsersView />
    </RequirePermission>
  );
}
