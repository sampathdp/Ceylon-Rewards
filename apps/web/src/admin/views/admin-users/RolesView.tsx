"use client";

import { Fragment } from "react";
import { Check } from "lucide-react";
import { BackLink } from "@/admin/components/ui/Detail";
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
    <div className="adm-card overflow-x-auto rounded-2xl border border-[var(--line)] bg-[var(--bg-1)] shadow-[var(--sh-1)]">
      <table className="w-full min-w-[640px] border-collapse text-[13px]">
        <thead>
          <tr>
            <th
              scope="col"
              className="sticky top-0 border-b border-[var(--line)] bg-[var(--bg-1)] px-3.5 py-2.5 text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-[var(--tx-2)]"
            >
              Permission
            </th>
            {roles.map((role) => (
              <th
                key={role.name}
                scope="col"
                className="sticky top-0 whitespace-nowrap border-b border-[var(--line)] bg-[var(--bg-1)] px-3 py-2.5 text-center text-[11px] font-semibold uppercase tracking-[0.06em] text-[var(--tx-2)]"
              >
                {role.label}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {[...groups.entries()].map(([group, permissions]) => (
            <Fragment key={group}>
              <tr>
                <th
                  colSpan={roles.length + 1}
                  scope="colgroup"
                  className="border-b border-[var(--line-soft)] bg-[var(--bg-2)] px-3.5 py-1.5 text-left text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ac-bright)]"
                >
                  {group.replace(/-/g, " ")}
                </th>
              </tr>
              {permissions.map((permission) => (
                <tr key={permission} className="transition-colors hover:bg-[var(--bg-2)]">
                  <th
                    scope="row"
                    className="num border-b border-[var(--line-soft)] px-3.5 py-2 text-left text-xs font-normal text-[var(--tx-1)]"
                  >
                    {permission}
                  </th>
                  {roles.map((role) => (
                    <td
                      key={role.name}
                      className="border-b border-[var(--line-soft)] px-3 py-2 text-center"
                    >
                      {role.permissions.includes(permission) ? (
                        <Check className="mx-auto size-4 text-[var(--ok)]" aria-label="Allowed" />
                      ) : (
                        <span aria-label="Not allowed" className="text-[var(--tx-3)]">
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
      <BackLink href="/admin-users">Admin users</BackLink>
      <PageHeader
        title="Roles"
        description="What each role is allowed to do. Roles are managed by developers for now; this page is read-only."
      />
      <QueryBoundary query={roles}>{(r) => <RolesTable roles={r.data} />}</QueryBoundary>
    </section>
  );
}
