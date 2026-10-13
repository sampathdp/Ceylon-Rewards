"use client";

import { runAction, type ActionState } from "@/admin/lib/api/action-state";
import { adminApi } from "@/admin/lib/api/client";
import { adminNavigate } from "@/admin/lib/api/navigate";
import { invalidateAdminData } from "@/admin/lib/api/refresh";

const text = (form: FormData, key: string): string | undefined =>
  String(form.get(key) ?? "").trim() || undefined;

export async function createAdminUserAction(_: ActionState, form: FormData): Promise<ActionState> {
  const result = await runAction(() =>
    adminApi.post("/admin/users", {
      email: text(form, "email"),
      password: String(form.get("password") ?? ""),
      display_name: text(form, "display_name"),
      job_title: text(form, "job_title") ?? null,
      roles: form.getAll("roles").map(String),
    }),
  );
  if (!result.ok) return { error: result.error, fieldErrors: result.fieldErrors };

  invalidateAdminData();
  adminNavigate("/admin-users");
  return { ok: true };
}

export async function syncRolesAction(
  userId: string,
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  const result = await runAction(() =>
    adminApi.put(`/admin/users/${encodeURIComponent(userId)}/roles`, {
      roles: form.getAll("roles").map(String),
    }),
  );
  if (result.ok) invalidateAdminData();
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}
