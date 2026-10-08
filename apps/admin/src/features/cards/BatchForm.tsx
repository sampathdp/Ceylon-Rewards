"use client";

import { useActionState } from "react";
import { Button } from "@/components/ui/Button";
import { Field } from "@/components/ui/Field";
import type { ActionState } from "@/lib/api/action-state";
import { generateBatchAction } from "./actions";
import type { CardBatch } from "./types";

type State = ActionState<{ batch: CardBatch; ticket: string }>;

export function BatchForm({ maxQuantity }: { maxQuantity: number }) {
  const [state, action, pending] = useActionState<State, FormData>(generateBatchAction, {});

  if (state.ok && state.data) {
    const { batch, ticket } = state.data;
    return (
      <div className="max-w-xl space-y-4 rounded-lg border border-border bg-surface p-5">
        <h2 className="text-base font-semibold">
          {batch.batch_code} generated: {batch.generated_count} cards
        </h2>
        <p className="rounded-md border border-amber-500/30 bg-amber-500/10 p-3 text-sm text-amber-200">
          Download the manufacturer file now. Card secrets are shown once and cannot be exported
          again. The download link works for 30 minutes and only for you. If you lose the file,
          generate a new batch.
        </p>
        <form action={`/admin/card-batches/${batch.id}/export`} method="post">
          <input type="hidden" name="ticket" value={ticket} />
          <Button type="submit">Download {batch.batch_code}.csv</Button>
        </form>
      </div>
    );
  }

  return (
    <form
      action={action}
      className="max-w-xl space-y-4 rounded-lg border border-border bg-surface p-5"
    >
      {state.error && (
        <p role="alert" className="text-sm text-red-400">
          {state.error}
        </p>
      )}
      <Field
        label="Quantity"
        name="quantity"
        type="number"
        min={1}
        max={maxQuantity}
        defaultValue={100}
        required
        hint={`Up to ${maxQuantity} cards per batch. All are created together or not at all.`}
        error={state.fieldErrors?.quantity?.[0]}
      />
      <Field
        label="Manufacturer (optional)"
        name="manufacturer"
        maxLength={120}
        error={state.fieldErrors?.manufacturer?.[0]}
      />
      <Field
        label="Notes (optional)"
        name="notes"
        maxLength={1000}
        error={state.fieldErrors?.notes?.[0]}
      />
      <Button type="submit" loading={pending}>
        Generate batch
      </Button>
    </form>
  );
}
