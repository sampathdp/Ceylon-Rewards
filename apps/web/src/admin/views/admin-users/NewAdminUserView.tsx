"use client";

import { PageHeader } from "@/admin/components/ui/PageHeader";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { AdminUserForm } from "@/admin/features/admin-users/AdminUserForm";
import type { RoleRow } from "@/admin/features/admin-users/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";

export function NewAdminUserView() {
  const roles = useAdminQuery<{ data: RoleRow[] }>("/admin/roles");

  return (
    <section>
      <PageHeader
        title="Add admin"
        description="Creates a staff account with the roles you choose."
      />
      <QueryBoundary query={roles}>{(r) => <AdminUserForm roles={r.data} />}</QueryBoundary>
    </section>
  );
}
