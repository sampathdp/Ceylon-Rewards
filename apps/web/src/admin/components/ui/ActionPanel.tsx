"use client";

import { useActionState, useState } from "react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import { Alert, SelectField } from "@/admin/components/ui/Form";
import { Modal, ModalFooter } from "@/admin/components/ui/Modal";
import type { ActionState } from "@/admin/lib/api/action-state";

export type PanelField = {
  name: string;
  label: string;
  type?: string;
  required?: boolean;
  hint?: string;
  /** When set, renders a select instead of a text input. */
  options?: { value: string; label: string }[];
};

export type PanelAction = {
  key: string;
  label: string;
  danger?: boolean;
  fields?: PanelField[];
  /** Shown at the top of the dialog. */
  description?: string;
  /** A bound server action; it re-checks permission and the API enforces it again. */
  run: (state: ActionState, form: FormData) => Promise<ActionState>;
};

/** A row of action buttons; each opens a small confirm dialog with its fields. Generic over module. */
export function ActionPanel({
  actions,
  empty = "No actions available.",
}: {
  actions: PanelAction[];
  empty?: string;
}) {
  const [open, setOpen] = useState<string | null>(null);
  if (actions.length === 0) return <p className="text-[12.5px] text-[var(--tx-2)]">{empty}</p>;
  const current = actions.find((a) => a.key === open);

  return (
    <>
      <div className="flex flex-wrap gap-2">
        {actions.map((a) => (
          <Button
            key={a.key}
            type="button"
            variant={a.danger ? "danger" : "secondary"}
            onClick={() => setOpen(a.key)}
          >
            {a.label}
          </Button>
        ))}
      </div>
      {current && (
        <Modal
          open
          title={current.label}
          description={current.description}
          onClose={() => setOpen(null)}
        >
          <ActionForm key={current.key} action={current} onDone={() => setOpen(null)} />
        </Modal>
      )}
    </>
  );
}

function ActionForm({ action, onDone }: { action: PanelAction; onDone: () => void }) {
  const [state, submit, pending] = useActionState(async (prev: ActionState, form: FormData) => {
    const result = await action.run(prev, form);
    if (result.ok) onDone();
    return result;
  }, {});

  return (
    <form action={submit} className="space-y-4">
      {state.error && <Alert>{state.error}</Alert>}
      {!action.fields?.length && (
        <p className="text-[13px] text-[var(--tx-1)]">Confirm to continue.</p>
      )}
      {(action.fields ?? []).map((field) =>
        field.options ? (
          <SelectField
            key={field.name}
            label={field.label}
            name={field.name}
            required={field.required}
            hint={field.hint}
            error={state.fieldErrors?.[field.name]?.[0]}
          >
            {!field.required && <option value="">Keep current</option>}
            {field.options.map((o) => (
              <option key={o.value} value={o.value}>
                {o.label}
              </option>
            ))}
          </SelectField>
        ) : (
          <Field
            key={field.name}
            label={field.label}
            name={field.name}
            type={field.type}
            required={field.required}
            hint={field.hint}
            error={state.fieldErrors?.[field.name]?.[0]}
          />
        ),
      )}
      <ModalFooter>
        <Button type="button" variant="ghost" onClick={onDone}>
          Cancel
        </Button>
        <Button type="submit" loading={pending} variant={action.danger ? "danger" : "primary"}>
          Confirm
        </Button>
      </ModalFooter>
    </form>
  );
}
