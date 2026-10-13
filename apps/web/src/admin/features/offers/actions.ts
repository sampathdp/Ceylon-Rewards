"use client";

import { runAction, type ActionState } from "@/admin/lib/api/action-state";
import { adminApi } from "@/admin/lib/api/client";
import { adminNavigate } from "@/admin/lib/api/navigate";
import { invalidateAdminData } from "@/admin/lib/api/refresh";
import type { Item } from "@/admin/lib/api/types";
import { localToIso } from "@/admin/lib/format";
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
  const result = await runAction(() =>
    adminApi.post<Item<OfferRow>>("/admin/offers", {
      partner_id: text(form, "partner_id"),
      starts_at: localToIso(String(form.get("starts_at") ?? "")) ?? null,
      ...offerBody(form),
    }),
  );
  if (!result.ok || !result.data) return { error: result.error, fieldErrors: result.fieldErrors };

  invalidateAdminData();
  adminNavigate(`/offers/${result.data.data.id}`);
  return { ok: true };
}

export async function updateOfferAction(
  id: string,
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  const startsAt = localToIso(String(form.get("starts_at") ?? ""));
  const result = await runAction(() =>
    adminApi.patch(`/admin/offers/${encodeURIComponent(id)}`, {
      ...offerBody(form),
      ...(startsAt ? { starts_at: startsAt } : {}),
    }),
  );
  if (result.ok) {
    invalidateAdminData();
  }
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}

export async function offerStatusAction(
  id: string,
  status: string,
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  const result = await runAction(() =>
    adminApi.put(`/admin/offers/${encodeURIComponent(id)}/status`, {
      status,
      reason: text(form, "reason"),
    }),
  );
  if (result.ok) {
    invalidateAdminData();
  }
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}

export async function deleteOfferAction(id: string): Promise<ActionState> {
  const result = await runAction(() => adminApi.delete(`/admin/offers/${encodeURIComponent(id)}`));
  if (!result.ok) return { error: result.error };

  invalidateAdminData();
  adminNavigate("/offers");
  return { ok: true };
}
