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

/** Set a colleague's password (`users.manage`). The API ends all of their sessions; the password is never stored or logged here. */
export async function resetAdminPasswordAction(
  userId: string,
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  const result = await runAction(() =>
    adminApi.put(`/admin/users/${encodeURIComponent(userId)}/password`, {
      password: String(form.get("password") ?? ""),
      password_confirmation: String(form.get("password_confirmation") ?? ""),
    }),
  );
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}

/** Peer-assisted MFA reset requires the verified manager's current password. */
export async function resetAdminMfaAction(
  userId: string,
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  const result = await runAction(() =>
    adminApi.delete(`/admin/users/${encodeURIComponent(userId)}/mfa`, {
      current_password: String(form.get("current_password") ?? ""),
    }),
  );
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}

/** Change your own password; the API asks for the current one, and keeps this session signed in. */
export async function changeMyPasswordAction(_: ActionState, form: FormData): Promise<ActionState> {
  const result = await runAction(() =>
    adminApi.put("/admin/auth/password", {
      current_password: String(form.get("current_password") ?? ""),
      password: String(form.get("password") ?? ""),
      password_confirmation: String(form.get("password_confirmation") ?? ""),
    }),
  );
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}
