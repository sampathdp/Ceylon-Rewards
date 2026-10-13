"use client";

import { useSearchParams } from "next/navigation";
import Link from "@/admin/components/ui/Link";
import { DataTable } from "@/admin/components/ui/DataTable";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { Pagination } from "@/admin/components/ui/Pagination";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { resetAdminPasswordAction, syncRolesAction } from "@/admin/features/admin-users/actions";
import { PasswordResetEditor } from "@/admin/features/admin-users/PasswordResetEditor";
import { RolesEditor } from "@/admin/features/admin-users/RolesEditor";
import type { AdminUserRow, RoleRow } from "@/admin/features/admin-users/types";
import { query } from "@/admin/lib/api/client";
import type { Page } from "@/admin/lib/api/types";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { formatDateTime } from "@/admin/lib/format";

export function AdminUsersView() {
  const session = useAdminSession();
  const page = useSearchParams().get("page") ?? undefined;
  const canManage = can(session, "users.manage");

  const users = useAdminQuery<Page<AdminUserRow>>(`/admin/users${query({ page })}`);
  const roles = useAdminQuery<{ data: RoleRow[] }>("/admin/roles");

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
      <QueryBoundary query={roles}>
        {(rolesResult) => (
          <QueryBoundary query={users}>
            {(users) => (
              <>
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
                              roles={rolesResult.data}
                              selected={u.roles.map((r) => r.name)}
                              action={syncRolesAction.bind(null, u.id)}
                            />
                            {u.id !== session.user.id && (
                              <PasswordResetEditor
                                action={resetAdminPasswordAction.bind(null, u.id)}
                              />
                            )}
                          </div>
                        ) : (
                          u.roles.map((r) => r.label).join(", ") || "None"
                        ),
                    },
                    { header: "Last sign-in", cell: (u) => formatDateTime(u.last_login_at) },
                  ]}
                />
                <Pagination meta={users.meta} basePath="/admin-users" params={{}} />
              </>
            )}
          </QueryBoundary>
        )}
      </QueryBoundary>
    </section>
  );
}
