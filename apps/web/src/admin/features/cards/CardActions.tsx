"use client";

import { useActionState, useState } from "react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import type { ActionState } from "@/admin/lib/api/action-state";
import { cardAction } from "./actions";
import type { CardActionName, CardStatusValue } from "./types";

type Props = {
  cardId: string;
  status: CardStatusValue;
  canAssign: boolean;
  canBlock: boolean;
};

type Entry = { action: CardActionName; label: string; danger?: boolean; needsMembership?: boolean };

/** Which lifecycle moves make sense for each status (docs/database/STATUS-TRANSITIONS.md). */
function available(status: CardStatusValue, canAssign: boolean, canBlock: boolean): Entry[] {
  const entries: Entry[] = [];
  if (canAssign && status === "unassigned")
    entries.push({ action: "assign", label: "Assign to membership", needsMembership: true });
  if (canAssign && status === "active") entries.push({ action: "unassign", label: "Unassign" });
  if (canBlock && (status === "active" || status === "pending"))
    entries.push({ action: "block", label: "Block", danger: true });
  if (canBlock && status === "blocked") entries.push({ action: "unblock", label: "Unblock" });
  if (canBlock && (status === "active" || status === "blocked"))
    entries.push({ action: "lost", label: "Mark lost", danger: true });
  return entries;
}

export function CardActions({ cardId, status, canAssign, canBlock }: Props) {
  const entries = available(status, canAssign, canBlock);
  const [open, setOpen] = useState<CardActionName | null>(null);

  if (entries.length === 0) {
    return <p className="text-sm text-muted">No actions available for a {status} card.</p>;
  }

  const current = entries.find((entry) => entry.action === open);

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap gap-2">
        {entries.map((entry) => (
          <Button
            key={entry.action}
            type="button"
            variant={entry.danger ? "danger" : "secondary"}
            onClick={() => setOpen(entry.action === open ? null : entry.action)}
          >
            {entry.label}
          </Button>
        ))}
      </div>
      {current && (
        <ActionForm
          key={current.action}
          cardId={cardId}
          entry={current}
          onDone={() => setOpen(null)}
        />
      )}
    </div>
  );
}

function ActionForm({
  cardId,
  entry,
  onDone,
}: {
  cardId: string;
  entry: Entry;
  onDone: () => void;
}) {
  const bound = async (state: ActionState, form: FormData) => {
    const result = await cardAction(cardId, entry.action, state, form);
    if (result.ok) onDone();
    return result;
  };
  const [state, action, pending] = useActionState(bound, {});

  return (
    <form
      action={action}
      className="max-w-md space-y-3 rounded-lg border border-border bg-surface p-4"
    >
      <p className="text-sm font-medium">{entry.label}</p>
      {state.error && (
        <p role="alert" className="text-sm text-red-400">
          {state.error}
        </p>
      )}
      {entry.needsMembership && (
        <Field
          label="Membership ID"
          name="membership"
          required
          maxLength={26}
          hint="The 26-character membership ID from the membership page."
          error={state.fieldErrors?.membership?.[0]}
        />
      )}
      <Field
        label="Reason (optional)"
        name="reason"
        maxLength={500}
        error={state.fieldErrors?.reason?.[0]}
      />
      <div className="flex gap-2">
        <Button type="submit" loading={pending} variant={entry.danger ? "danger" : "primary"}>
          Confirm
        </Button>
        <Button type="button" variant="ghost" onClick={onDone}>
          Cancel
        </Button>
      </div>
    </form>
  );
}
