"use client";

import Link from "@/admin/components/ui/Link";
import { Fragment } from "react";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import type { RoleRow } from "@/admin/features/admin-users/types";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { PERMISSIONS } from "@/admin/lib/auth/permissions";

function RolesTable({ roles }: { roles: RoleRow[] }) {
  const groups = new Map<string, string[]>();
  for (const permission of PERMISSIONS) {
    const group = permission.split(".")[0];
    groups.set(group, [...(groups.get(group) ?? []), permission]);
  }

  return (
    <div className="overflow-x-auto rounded-lg border border-border">
      <table className="w-full min-w-[640px] border-collapse text-sm">
        <thead className="bg-surface text-left text-xs uppercase tracking-wide text-muted">
          <tr>
            <th scope="col" className="px-4 py-2.5 font-medium">
              Permission
            </th>
            {roles.map((role) => (
              <th key={role.name} scope="col" className="px-3 py-2.5 text-center font-medium">
                {role.label}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {[...groups.entries()].map(([group, permissions]) => (
            <Fragment key={group}>
              <tr className="bg-surface/60">
                <th
                  colSpan={roles.length + 1}
                  scope="colgroup"
                  className="px-4 py-1.5 text-left text-xs font-semibold capitalize text-muted"
                >
                  {group.replace(/-/g, " ")}
                </th>
              </tr>
              {permissions.map((permission) => (
                <tr key={permission} className="border-t border-border">
                  <th scope="row" className="px-4 py-2 text-left font-mono text-xs font-normal">
                    {permission}
                  </th>
                  {roles.map((role) => (
                    <td key={role.name} className="px-3 py-2 text-center">
                      {role.permissions.includes(permission) ? (
                        <span aria-label="Allowed">●</span>
                      ) : (
                        <span aria-label="Not allowed" className="text-muted/40">
                          ·
                        </span>
                      )}
                    </td>
                  ))}
                </tr>
              ))}
            </Fragment>
          ))}
        </tbody>
      </table>
    </div>
  );
}

export function RolesView() {
  const roles = useAdminQuery<{ data: RoleRow[] }>("/admin/roles");

  return (
    <section>
      <Link href="/admin-users" className="text-xs text-muted hover:text-foreground">
        ← Admin users
      </Link>
      <PageHeader
        title="Roles"
        description="What each role is allowed to do. Roles are managed by developers for now; this page is read-only."
      />
      <QueryBoundary query={roles}>{(r) => <RolesTable roles={r.data} />}</QueryBoundary>
    </section>
  );
}
