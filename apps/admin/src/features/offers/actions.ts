"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { runAction, type ActionState } from "@/lib/api/action-state";
import { adminApi } from "@/lib/api/server";
import type { Item } from "@/lib/api/types";
import { requirePermission } from "@/lib/auth/session";
import { localToIso } from "@/lib/format";
import type { OfferRow } from "./types";

const text = (form: FormData, key: string): string | undefined =>
  String(form.get(key) ?? "").trim() || undefined;
const nullable = (form: FormData, key: string): string | null => text(form, key) ?? null;

function offerBody(form: FormData) {
  return {
    title: text(form, "title"),
    summary: nullable(form, "summary"),
    description: nullable(form, "description"),
    cta_label: nullable(form, "cta_label"),
    cta_url: nullable(form, "cta_url"),
    ends_at: localToIso(String(form.get("ends_at") ?? "")) ?? null,
    is_featured: form.get("is_featured") === "on",
    display_order: Number(form.get("display_order") || 0),
  };
}

export async function createOfferAction(_: ActionState, form: FormData): Promise<ActionState> {
  await requirePermission("offers.create");

  const result = await runAction(() =>
    adminApi.post<Item<OfferRow>>("/admin/offers", {
      partner_id: text(form, "partner_id"),
      starts_at: localToIso(String(form.get("starts_at") ?? "")) ?? null,
      ...offerBody(form),
    }),
  );
  if (!result.ok || !result.data) return { error: result.error, fieldErrors: result.fieldErrors };

  revalidatePath("/offers");
  redirect(`/offers/${result.data.data.id}`);
}

export async function updateOfferAction(
  id: string,
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  await requirePermission("offers.update");

  const startsAt = localToIso(String(form.get("starts_at") ?? ""));
  const result = await runAction(() =>
    adminApi.patch(`/admin/offers/${encodeURIComponent(id)}`, {
      ...offerBody(form),
      ...(startsAt ? { starts_at: startsAt } : {}),
    }),
  );
  if (result.ok) {
    revalidatePath(`/offers/${id}`);
    revalidatePath("/offers");
  }
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}

export async function offerStatusAction(
  id: string,
  status: string,
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  await requirePermission("offers.update");

  const result = await runAction(() =>
    adminApi.put(`/admin/offers/${encodeURIComponent(id)}/status`, {
      status,
      reason: text(form, "reason"),
    }),
  );
  if (result.ok) {
    revalidatePath(`/offers/${id}`);
    revalidatePath("/offers");
  }
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}

export async function deleteOfferAction(id: string): Promise<ActionState> {
  await requirePermission("offers.delete");

  const result = await runAction(() => adminApi.delete(`/admin/offers/${encodeURIComponent(id)}`));
  if (!result.ok) return { error: result.error };

  revalidatePath("/offers");
  redirect("/offers");
}
