"use client";

import { runAction, type ActionState } from "@/admin/lib/api/action-state";
import { adminApi } from "@/admin/lib/api/client";
import { invalidateAdminData } from "@/admin/lib/api/refresh";

export async function customerSuspensionAction(
  customerId: string,
  mode: "suspend" | "reinstate",
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  const reason = String(form.get("reason") ?? "").trim() || undefined;
  const path = `/admin/customers/${encodeURIComponent(customerId)}/suspension`;

  const result = await runAction(() =>
    mode === "suspend" ? adminApi.post(path, { reason }) : adminApi.delete(path, { reason }),
  );
  if (result.ok) {
    invalidateAdminData();
  }
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}
