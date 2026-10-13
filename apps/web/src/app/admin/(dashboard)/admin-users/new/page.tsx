import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { NewAdminUserView } from "@/admin/views/admin-users/NewAdminUserView";

export const metadata: Metadata = { title: "Add admin" };

export default function Page() {
  return (
    <RequirePermission permission="users.manage">
      <NewAdminUserView />
    </RequirePermission>
  );
}
