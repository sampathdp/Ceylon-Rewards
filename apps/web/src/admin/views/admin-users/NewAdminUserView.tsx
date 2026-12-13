"use client";

import { BackLink } from "@/admin/components/ui/Detail";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { AdminUserForm } from "@/admin/features/admin-users/AdminUserForm";
import type { RoleRow } from "@/admin/features/admin-users/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";

export function NewAdminUserView() {
  const roles = useAdminQuery<{ data: RoleRow[] }>("/admin/roles");

  return (
    <section>
      <BackLink href="/admin-users">Admin users</BackLink>
      <PageHeader
        title="Add admin"
        description="Creates a staff account with the roles you choose."
      />
      <QueryBoundary query={roles}>{(r) => <AdminUserForm roles={r.data} />}</QueryBoundary>
    </section>
  );
}
