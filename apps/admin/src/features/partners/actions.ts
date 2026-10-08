"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { runAction, type ActionState } from "@/lib/api/action-state";
import { adminApi } from "@/lib/api/server";
import type { Item } from "@/lib/api/types";
import { requirePermission } from "@/lib/auth/session";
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
  await requirePermission("partners.create");

  const result = await runAction(() =>
    adminApi.post<Item<PartnerRow>>("/admin/partners", {
      ...profileBody(form),
      slug: text(form, "slug"),
    }),
  );
  if (!result.ok || !result.data) return { error: result.error, fieldErrors: result.fieldErrors };

  revalidatePath("/partners");
  redirect(`/partners/${result.data.data.id}`);
}

export async function updatePartnerAction(
  id: string,
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  await requirePermission("partners.update");

  const slug = text(form, "slug");
  const result = await runAction(() =>
    adminApi.patch(`/admin/partners/${encodeURIComponent(id)}`, {
      ...profileBody(form),
      ...(slug ? { slug } : {}),
    }),
  );
  if (result.ok) {
    revalidatePath(`/partners/${id}`);
    revalidatePath("/partners");
  }
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}

export async function partnerStatusAction(
  id: string,
  status: string,
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  await requirePermission("partners.update");

  const result = await runAction(() =>
    adminApi.put(`/admin/partners/${encodeURIComponent(id)}/status`, {
      status,
      reason: text(form, "reason"),
    }),
  );
  if (result.ok) {
    revalidatePath(`/partners/${id}`);
    revalidatePath("/partners");
  }
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}

export async function deletePartnerAction(id: string): Promise<ActionState> {
  await requirePermission("partners.delete");

  const result = await runAction(() =>
    adminApi.delete(`/admin/partners/${encodeURIComponent(id)}`),
  );
  if (!result.ok) return { error: result.error };

  revalidatePath("/partners");
  redirect("/partners");
}
