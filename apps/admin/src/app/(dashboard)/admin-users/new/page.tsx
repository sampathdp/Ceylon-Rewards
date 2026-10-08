import type { Metadata } from "next";
import { PageHeader } from "@/components/ui/PageHeader";
import { AdminUserForm } from "@/features/admin-users/AdminUserForm";
import type { RoleRow } from "@/features/admin-users/types";
import { adminApi } from "@/lib/api/server";
import { requirePermission } from "@/lib/auth/session";

export const metadata: Metadata = { title: "Add admin" };

export default async function NewAdminUserPage() {
  await requirePermission("users.manage");
  const roles = await adminApi.get<{ data: RoleRow[] }>("/admin/roles");

  return (
    <section>
      <PageHeader
        title="Add admin"
        description="Creates a staff account with the roles you choose."
      />
      <AdminUserForm roles={roles.data} />
    </section>
  );
}
