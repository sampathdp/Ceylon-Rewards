import type { Metadata } from "next";
import Link from "next/link";
import { Fragment } from "react";
import { PageHeader } from "@/components/ui/PageHeader";
import type { RoleRow } from "@/features/admin-users/types";
import { adminApi } from "@/lib/api/server";
import { PERMISSIONS } from "@/lib/auth/permissions";
import { requirePermission } from "@/lib/auth/session";

export const metadata: Metadata = { title: "Roles" };

export default async function RolesPage() {
  await requirePermission("users.view");
  const roles = (await adminApi.get<{ data: RoleRow[] }>("/admin/roles")).data;

  const groups = new Map<string, string[]>();
  for (const permission of PERMISSIONS) {
    const group = permission.split(".")[0];
    groups.set(group, [...(groups.get(group) ?? []), permission]);
  }

  return (
    <section>
      <Link href="/admin-users" className="text-xs text-muted hover:text-foreground">
        ← Admin users
      </Link>
      <PageHeader
        title="Roles"
        description="What each role is allowed to do. Roles are managed by developers for now; this page is read-only."
      />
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
    </section>
  );
}
