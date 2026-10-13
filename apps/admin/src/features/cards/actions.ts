"use server";

import { revalidatePath } from "next/cache";
import { runAction, type ActionState } from "@/lib/api/action-state";
import { adminApi } from "@/lib/api/server";
import type { Item } from "@/lib/api/types";
import { requirePermission } from "@/lib/auth/session";
import type { CardActionName, CardBatch } from "./types";

const blank = (value: FormDataEntryValue | null): string | undefined => {
  const text = String(value ?? "").trim();
  return text === "" ? undefined : text;
};

export async function generateBatchAction(
  _: ActionState<{ batch: CardBatch; ticket: string }>,
  form: FormData,
): Promise<ActionState<{ batch: CardBatch; ticket: string }>> {
  await requirePermission("cards.batch");

  const result = await runAction(async () => {
    const response = await adminApi.post<Item<CardBatch> & { export_ticket: string }>(
      "/admin/card-batches",
      {
        quantity: Number(form.get("quantity")),
        manufacturer: blank(form.get("manufacturer")),
        notes: blank(form.get("notes")),
      },
    );
    return { batch: response.data, ticket: response.export_ticket };
  });

  if (result.ok) revalidatePath("/card-batches");
  return result;
}

const ENDPOINTS: Record<
  CardActionName,
  { method: "post" | "delete"; suffix: string; permission: "cards.assign" | "cards.block" }
> = {
  assign: { method: "post", suffix: "assign", permission: "cards.assign" },
  unassign: { method: "post", suffix: "unassign", permission: "cards.assign" },
  block: { method: "post", suffix: "block", permission: "cards.block" },
  unblock: { method: "delete", suffix: "block", permission: "cards.block" },
  lost: { method: "post", suffix: "lost", permission: "cards.block" },
};

/** One entry point for the card lifecycle buttons; the API enforces the same abilities again. */
export async function cardAction(
  cardId: string,
  action: CardActionName,
  _: ActionState,
  form: FormData,
): Promise<ActionState> {
  const endpoint = ENDPOINTS[action];
  await requirePermission(endpoint.permission);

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
    revalidatePath(`/cards/${cardId}`);
    revalidatePath("/cards");
  }
  return { ok: result.ok, error: result.error, fieldErrors: result.fieldErrors };
}

export async function deleteBatchAction(id: string): Promise<ActionState> {
  await requirePermission("cards.batch");

  const result = await runAction(() =>
    adminApi.delete(`/admin/card-batches/${encodeURIComponent(id)}`),
  );
  if (result.ok) revalidatePath("/card-batches");
  return { ok: result.ok, error: result.error };
}
