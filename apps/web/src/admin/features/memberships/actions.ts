"use client";

import { runAction, type ActionState } from "@/admin/lib/api/action-state";
import { adminApi } from "@/admin/lib/api/client";
import type { Item } from "@/admin/lib/api/types";
import { adminNavigate } from "@/admin/lib/api/navigate";
import { invalidateAdminData } from "@/admin/lib/api/refresh";
import type { MembershipRow } from "./types";

const text = (form: FormData, key: string): string | undefined =>
  String(form.get(key) ?? "").trim() || undefined;

type Mode = "activate" | "renew" | "suspend" | "reinstate";

export async function membershipAction(
  id: string,
  mode: Mode,
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  const base = `/admin/memberships/${encodeURIComponent(id)}`;

  const result = await runAction(() => {
    switch (mode) {
      case "activate":
        return adminApi.post(`${base}/activation`);
      case "renew":
        return adminApi.post(`${base}/renewals`, { plan_id: text(form, "plan_id") });
      case "suspend":
        return adminApi.post(`${base}/suspension`, { reason: text(form, "reason") });
      case "reinstate":
        return adminApi.delete(`${base}/suspension`, { reason: text(form, "reason") });
    }
  });

  if (result.ok) {
    invalidateAdminData();
  }
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}

/** Creates the membership and opens it. Navigation happens after runAction succeeds. */
export async function createMembershipAction(_: ActionState, form: FormData): Promise<ActionState> {
  const result = await runAction(async () =>
    adminApi.post<Item<MembershipRow>>("/admin/memberships", {
      customer_id: text(form, "customer_id"),
      plan_id: text(form, "plan_id"),
      status: text(form, "status"),
      starts_at: text(form, "starts_at"),
    }),
  );

  if (!result.ok || !result.data) {
    return { error: result.error, fieldErrors: result.fieldErrors };
  }
  invalidateAdminData();
  adminNavigate(`/memberships/${result.data.data.id}`);
  return { ok: true };
}
