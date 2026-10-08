"use server";

import { revalidatePath } from "next/cache";
import { runAction, type ActionState } from "@/lib/api/action-state";
import { adminApi } from "@/lib/api/server";
import { requirePermission } from "@/lib/auth/session";

export async function customerSuspensionAction(
  customerId: string,
  mode: "suspend" | "reinstate",
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  await requirePermission("customers.suspend");
  const reason = String(form.get("reason") ?? "").trim() || undefined;
  const path = `/admin/customers/${encodeURIComponent(customerId)}/suspension`;

  const result = await runAction(() =>
    mode === "suspend" ? adminApi.post(path, { reason }) : adminApi.delete(path, { reason }),
  );
  if (result.ok) {
    revalidatePath(`/customers/${customerId}`);
    revalidatePath("/customers");
  }
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}
