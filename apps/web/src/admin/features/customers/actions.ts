"use client";

import { runAction, type ActionState } from "@/admin/lib/api/action-state";
import { adminApi } from "@/admin/lib/api/client";
import { adminNavigate } from "@/admin/lib/api/navigate";
import { invalidateAdminData } from "@/admin/lib/api/refresh";
import type { Item } from "@/admin/lib/api/types";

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

/**
 * Creates the customer (the API generates the ID) and opens their page. Sent as multipart so a photo
 * can ride along. With an `organization` the account joins it; with `next=membership` the admin goes
 * straight on to selling the new member a plan (platform members, whose card is assigned at the sale);
 * with `stay` the admin stays where they are.
 */
export async function createCustomerAction(_: ActionState, form: FormData): Promise<ActionState> {
  const body = new FormData();
  for (const key of ["first_name", "last_name", "email", "phone", "password"]) {
    body.set(key, String(form.get(key) ?? "").trim());
  }
  // Checkboxes: laravel reads "1"/"0" as booleans.
  body.set("marketing_opt_in", form.get("marketing_opt_in") ? "1" : "0");
  body.set("terms_accepted", form.get("terms_accepted") ? "1" : "0");
  const organization = String(form.get("organization") ?? "").trim();
  if (organization) body.set("organization", organization);
  const photo = form.get("photo");
  if (photo instanceof File && photo.size > 0) body.set("photo", photo);

  const result = await runAction(() =>
    adminApi.post<Item<{ id: string }>>("/admin/customers", body),
  );
  if (!result.ok || !result.data) {
    return { error: result.error, fieldErrors: result.fieldErrors };
  }

  invalidateAdminData();
  const id = encodeURIComponent(result.data.data.id);
  if (form.get("next") === "membership") adminNavigate(`/memberships/new?customer=${id}`);
  // `stay`: the dialog closes and the current page (organization, customer list) refreshes.
  else if (!form.get("stay")) adminNavigate(`/customers/${id}`);
  return { ok: true };
}
