import type { Metadata } from "next";
import Link from "next/link";
import { DataTable } from "@/components/ui/DataTable";
import { PageHeader } from "@/components/ui/PageHeader";
import { Pagination } from "@/components/ui/Pagination";
import { StatusBadge } from "@/components/ui/StatusBadge";
import { syncRolesAction } from "@/features/admin-users/actions";
import { RolesEditor } from "@/features/admin-users/RolesEditor";
import type { AdminUserRow, RoleRow } from "@/features/admin-users/types";
import { adminApi, query } from "@/lib/api/server";
import type { Page } from "@/lib/api/types";
import { can, requirePermission } from "@/lib/auth/session";
import { formatDateTime } from "@/lib/format";

export const metadata: Metadata = { title: "Admin users" };

export default async function AdminUsersPage({
  searchParams,
}: {
  searchParams: Promise<{ page?: string }>;
}) {
  const session = await requirePermission("users.view");
  const { page } = await searchParams;
  const canManage = can(session, "users.manage");

  const [users, roles] = await Promise.all([
    adminApi.get<Page<AdminUserRow>>(`/admin/users${query({ page })}`),
    adminApi.get<{ data: RoleRow[] }>("/admin/roles"),
  ]);

  return (
    <section>
      <PageHeader
        title="Admin users"
        description="Staff who can sign in to this panel."
        actions={
          <>
            <Link href="/admin-users/roles" className="text-sm text-accent underline">
              What each role can do
            </Link>
            {canManage && (
              <Link
                href="/admin-users/new"
                className="rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-black hover:brightness-110"
              >
                Add admin
              </Link>
            )}
          </>
        }
      />
      <DataTable
        rows={users.data}
        rowKey={(u) => u.id}
        columns={[
          {
            header: "Admin",
            cell: (u) => (
              <span>
                {u.name ?? u.email}
                <span className="block text-xs text-muted">
                  {u.email}
                  {u.job_title ? ` · ${u.job_title}` : ""}
                </span>
              </span>
            ),
          },
          { header: "Status", cell: (u) => <StatusBadge status={u.status} /> },
          {
            header: "Roles",
            cell: (u) =>
              canManage ? (
                <div className="space-y-2">
                  <p>{u.roles.map((r) => r.label).join(", ") || "None"}</p>
                  <RolesEditor
                    userId={u.id}
                    roles={roles.data}
                    selected={u.roles.map((r) => r.name)}
                    action={syncRolesAction.bind(null, u.id)}
                  />
                </div>
              ) : (
                u.roles.map((r) => r.label).join(", ") || "None"
              ),
          },
          { header: "Last sign-in", cell: (u) => formatDateTime(u.last_login_at) },
        ]}
      />
      <Pagination meta={users.meta} basePath="/admin-users" params={{}} />
    </section>
  );
}
