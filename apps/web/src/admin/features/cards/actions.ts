"use client";

import { runAction, type ActionState } from "@/admin/lib/api/action-state";
import { adminApi } from "@/admin/lib/api/client";
import { invalidateAdminData } from "@/admin/lib/api/refresh";
import type { Item } from "@/admin/lib/api/types";
import type { CardActionName, CardBatch } from "./types";

const blank = (value: FormDataEntryValue | null): string | undefined => {
  const text = String(value ?? "").trim();
  return text === "" ? undefined : text;
};

export async function generateBatchAction(
  _: ActionState<{ batch: CardBatch; ticket: string }>,
  form: FormData,
): Promise<ActionState<{ batch: CardBatch; ticket: string }>> {
  const result = await runAction(async () => {
    const response = await adminApi.post<Item<CardBatch> & { export_ticket: string }>(
      "/admin/card-batches",
      {
        organization: blank(form.get("organization")),
        quantity: Number(form.get("quantity")),
        manufacturer: blank(form.get("manufacturer")),
        notes: blank(form.get("notes")),
      },
    );
    return { batch: response.data, ticket: response.export_ticket };
  });

  if (result.ok) invalidateAdminData();
  return result;
}

const ENDPOINTS: Record<CardActionName, { method: "post" | "delete"; suffix: string }> = {
  assign: { method: "post", suffix: "assign" },
  unassign: { method: "post", suffix: "unassign" },
  block: { method: "post", suffix: "block" },
  unblock: { method: "delete", suffix: "block" },
  lost: { method: "post", suffix: "lost" },
};

/** One entry point for the card lifecycle buttons; the API enforces the same abilities again. */
export async function cardAction(
  cardId: string,
  action: CardActionName,
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  const endpoint = ENDPOINTS[action];

  const body = {
    reason: blank(form.get("reason")),
    ...(action === "assign" ? { membership: blank(form.get("membership")) } : {}),
  };

  const result = await runAction(() =>
    adminApi[endpoint.method](
      `/admin/cards/${encodeURIComponent(cardId)}/${endpoint.suffix}`,
      body,
    ),
  );

  if (result.ok) {
    invalidateAdminData();
  }
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}

export async function deleteBatchAction(id: string): Promise<ActionState> {
  const result = await runAction(() =>
    adminApi.delete(`/admin/card-batches/${encodeURIComponent(id)}`),
  );
  if (result.ok) invalidateAdminData();
  return { ok: result.ok, error: result.error };
}
