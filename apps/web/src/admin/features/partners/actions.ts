"use client";

import { runAction, type ActionState } from "@/admin/lib/api/action-state";
import { adminApi } from "@/admin/lib/api/client";
import { adminNavigate } from "@/admin/lib/api/navigate";
import { invalidateAdminData } from "@/admin/lib/api/refresh";
import type { Item } from "@/admin/lib/api/types";
import type { PartnerRow } from "./types";

const text = (form: FormData, key: string): string | undefined =>
  String(form.get(key) ?? "").trim() || undefined;
/** For PATCH: an emptied optional field must clear the value, so send null rather than omit it. */
const nullable = (form: FormData, key: string): string | null => text(form, key) ?? null;

function profileBody(form: FormData) {
  return {
    business_name: text(form, "business_name"),
    legal_name: nullable(form, "legal_name"),
    description: nullable(form, "description"),
    website_url: nullable(form, "website_url"),
    is_featured: form.get("is_featured") === "on",
    category_ids: form.getAll("category_ids").map(String),
  };
}

export async function createPartnerAction(_: ActionState, form: FormData): Promise<ActionState> {
  const result = await runAction(() =>
    adminApi.post<Item<PartnerRow>>("/admin/partners", {
      ...profileBody(form),
      slug: text(form, "slug"),
    }),
  );
  if (!result.ok || !result.data) return { error: result.error, fieldErrors: result.fieldErrors };

  invalidateAdminData();
  adminNavigate(`/partners/${result.data.data.id}`);
  return { ok: true };
}

export async function updatePartnerAction(
  id: string,
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  const slug = text(form, "slug");
  const result = await runAction(() =>
    adminApi.patch(`/admin/partners/${encodeURIComponent(id)}`, {
      ...profileBody(form),
      ...(slug ? { slug } : {}),
    }),
  );
  if (result.ok) {
    invalidateAdminData();
  }
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}

export async function partnerStatusAction(
  id: string,
  status: string,
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  const result = await runAction(() =>
    adminApi.put(`/admin/partners/${encodeURIComponent(id)}/status`, {
      status,
      reason: text(form, "reason"),
    }),
  );
  if (result.ok) {
    invalidateAdminData();
  }
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}

export async function deletePartnerAction(id: string): Promise<ActionState> {
  const result = await runAction(() =>
    adminApi.delete(`/admin/partners/${encodeURIComponent(id)}`),
  );
  if (!result.ok) return { error: result.error };

  invalidateAdminData();
  adminNavigate("/partners");
  return { ok: true };
}
