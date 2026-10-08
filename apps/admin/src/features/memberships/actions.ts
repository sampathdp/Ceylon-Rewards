"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { runAction, type ActionState } from "@/lib/api/action-state";
import { adminApi } from "@/lib/api/server";
import type { Item } from "@/lib/api/types";
import { requirePermission } from "@/lib/auth/session";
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
  await requirePermission(
    mode === "renew"
      ? "memberships.renew"
      : mode === "activate"
        ? "memberships.create"
        : "memberships.suspend",
  );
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
    revalidatePath(`/memberships/${id}`);
    revalidatePath("/memberships");
  }
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}

/** Creates the membership and opens it. Redirect happens outside runAction so it propagates. */
export async function createMembershipAction(_: ActionState, form: FormData): Promise<ActionState> {
  await requirePermission("memberships.create");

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
  revalidatePath("/memberships");
  redirect(`/memberships/${result.data.data.id}`);
}
