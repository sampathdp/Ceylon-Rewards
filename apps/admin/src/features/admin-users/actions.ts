"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { runAction, type ActionState } from "@/lib/api/action-state";
import { adminApi } from "@/lib/api/server";
import { requirePermission } from "@/lib/auth/session";

const text = (form: FormData, key: string): string | undefined =>
  String(form.get(key) ?? "").trim() || undefined;

export async function createAdminUserAction(_: ActionState, form: FormData): Promise<ActionState> {
  await requirePermission("users.manage");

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

  revalidatePath("/admin-users");
  redirect("/admin-users");
}

export async function syncRolesAction(
  userId: string,
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  await requirePermission("users.manage");

  const result = await runAction(() =>
    adminApi.put(`/admin/users/${encodeURIComponent(userId)}/roles`, {
      roles: form.getAll("roles").map(String),
    }),
  );
  if (result.ok) revalidatePath("/admin-users");
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}
