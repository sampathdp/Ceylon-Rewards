"use client";

import { useState } from "react";
import { useSearchParams } from "next/navigation";
import { KeyRound, Plus, ShieldCheck, ShieldOff, UserCog } from "lucide-react";
import { Button, LinkButton } from "@/admin/components/ui/Button";
import { DataTable, subLine } from "@/admin/components/ui/DataTable";
import { Modal } from "@/admin/components/ui/Modal";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { Pagination } from "@/admin/components/ui/Pagination";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import {
  resetAdminMfaAction,
  resetAdminPasswordAction,
  syncRolesAction,
} from "@/admin/features/admin-users/actions";
import { MfaResetEditor } from "@/admin/features/admin-users/MfaResetEditor";
import { PasswordResetEditor } from "@/admin/features/admin-users/PasswordResetEditor";
import { RolesEditor } from "@/admin/features/admin-users/RolesEditor";
import type { AdminUserRow, RoleRow } from "@/admin/features/admin-users/types";
import { query } from "@/admin/lib/api/client";
import type { Page } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { formatDateTime } from "@/admin/lib/format";

type Dialog = { kind: "roles" | "password" | "mfa"; user: AdminUserRow } | null;

const TITLES = { roles: "Edit roles", password: "Reset password", mfa: "Reset MFA" } as const;

function initials(name: string): string {
  const parts = name
    .trim()
    .split(/[\s@.]+/)
    .filter(Boolean);
  return ((parts[0]?.[0] ?? "") + (parts[1]?.[0] ?? "")).toUpperCase() || "?";
}

export function AdminUsersView() {
  const session = useAdminSession();
  const page = useSearchParams().get("page") ?? undefined;
  const canManage = can(session, "users.manage");
  const [dialog, setDialog] = useState<Dialog>(null);

  const users = useAdminQuery<Page<AdminUserRow>>(`/admin/users${query({ page })}`);
  const roles = useAdminQuery<{ data: RoleRow[] }>("/admin/roles");
  const close = () => setDialog(null);

  return (
    <section>
      <PageHeader
        title="Admin users"
        description="Staff who can sign in to this panel."
        actions={
          <>
            <LinkButton href="/admin-users/roles" variant="secondary">
              <ShieldCheck className="size-4" aria-hidden />
              Role permissions
            </LinkButton>
            {canManage && (
              <LinkButton href="/admin-users/new">
                <Plus className="size-4" aria-hidden />
                Add admin
              </LinkButton>
            )}
          </>
        }
      />
      <QueryBoundary query={roles}>
        {(rolesResult) => (
          <QueryBoundary query={users}>
            {(list) => (
              <>
                <DataTable
                  rows={list.data}
                  rowKey={(u) => u.id}
                  footer={<Pagination meta={list.meta} basePath="/admin-users" params={{}} />}
                  columns={[
                    {
                      header: "Admin",
                      cell: (u) => (
                        <span className="flex items-center gap-3">
                          <span className="grid size-8 shrink-0 place-items-center rounded-full border border-[var(--ac-line)] bg-[var(--ac-dim)] text-[11px] font-bold text-[var(--ac-bright)]">
                            {initials(u.name ?? u.email)}
                          </span>
                          <span className="min-w-0">
                            <span className="font-semibold text-[var(--tx-0)]">
                              {u.name ?? u.email}
                            </span>
                            <span className={subLine}>
                              {u.email}
                              {u.job_title ? ` · ${u.job_title}` : ""}
                            </span>
                          </span>
                        </span>
                      ),
                    },
                    { header: "Status", cell: (u) => <StatusBadge status={u.status} /> },
                    {
                      header: "Roles",
                      cell: (u) =>
                        u.roles.length ? (
                          <span className="flex flex-wrap gap-1">
                            {u.roles.map((r) => (
                              <StatusBadge key={r.name} status={r.label} tone="info" />
                            ))}
                          </span>
                        ) : (
                          <span className="text-[var(--tx-3)]">None</span>
                        ),
                    },
                    { header: "Last sign-in", cell: (u) => formatDateTime(u.last_login_at) },
                    ...(canManage
                      ? [
                          {
                            header: "",
                            align: "right" as const,
                            cell: (u: AdminUserRow) => (
                              <span className="flex justify-end gap-1">
                                <Button
                                  size="sm"
                                  variant="ghost"
                                  onClick={() => setDialog({ kind: "roles", user: u })}
                                >
                                  <UserCog className="size-3.5" aria-hidden />
                                  Roles
                                </Button>
                                {u.id !== session.user.id && (
                                  <>
                                    <Button
                                      size="sm"
                                      variant="ghost"
                                      onClick={() => setDialog({ kind: "password", user: u })}
                                    >
                                      <KeyRound className="size-3.5" aria-hidden />
                                      Password
                                    </Button>
                                    <Button
                                      size="sm"
                                      variant="ghost"
                                      onClick={() => setDialog({ kind: "mfa", user: u })}
                                    >
                                      <ShieldOff className="size-3.5" aria-hidden />
                                      MFA
                                    </Button>
                                  </>
                                )}
                              </span>
                            ),
                          },
                        ]
                      : []),
                  ]}
                />
                {dialog && (
                  <Modal
                    open
                    title={TITLES[dialog.kind]}
                    description={`${dialog.user.name ?? dialog.user.email} · ${dialog.user.email}`}
                    onClose={close}
                    wide={dialog.kind === "roles"}
                  >
                    {dialog.kind === "roles" && (
                      <RolesEditor
                        userId={dialog.user.id}
                        roles={rolesResult.data}
                        selected={dialog.user.roles.map((r) => r.name)}
                        action={syncRolesAction.bind(null, dialog.user.id)}
                        onClose={close}
                      />
                    )}
                    {dialog.kind === "password" && (
                      <PasswordResetEditor
                        action={resetAdminPasswordAction.bind(null, dialog.user.id)}
                        onClose={close}
                      />
                    )}
                    {dialog.kind === "mfa" && (
                      <MfaResetEditor
                        action={resetAdminMfaAction.bind(null, dialog.user.id)}
                        onClose={close}
                      />
                    )}
                  </Modal>
                )}
              </>
            )}
          </QueryBoundary>
        )}
      </QueryBoundary>
    </section>
  );
}
