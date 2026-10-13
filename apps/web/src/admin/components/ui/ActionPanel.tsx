"use client";

import { useActionState, useState } from "react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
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
  /** A bound server action; it re-checks permission and the API enforces it again. */
  run: (state: ActionState, form: FormData) => Promise<ActionState>;
};

/** A row of action buttons; choosing one opens its small form. Generic over module. */
export function ActionPanel({ actions }: { actions: PanelAction[] }) {
  const [open, setOpen] = useState<string | null>(null);
  if (actions.length === 0) return <p className="text-sm text-muted">No actions available.</p>;
  const current = actions.find((a) => a.key === open);

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap gap-2">
        {actions.map((a) => (
          <Button
            key={a.key}
            type="button"
            variant={a.danger ? "danger" : "secondary"}
            onClick={() => setOpen(a.key === open ? null : a.key)}
          >
            {a.label}
          </Button>
        ))}
      </div>
      {current && <PanelForm key={current.key} action={current} onDone={() => setOpen(null)} />}
    </div>
  );
}

function PanelForm({ action, onDone }: { action: PanelAction; onDone: () => void }) {
  const [state, submit, pending] = useActionState(async (prev: ActionState, form: FormData) => {
    const result = await action.run(prev, form);
    if (result.ok) onDone();
    return result;
  }, {});

  return (
    <form
      action={submit}
      className="max-w-md space-y-3 rounded-lg border border-border bg-surface p-4"
    >
      <p className="text-sm font-medium">{action.label}</p>
      {state.error && (
        <p role="alert" className="text-sm text-red-400">
          {state.error}
        </p>
      )}
      {(action.fields ?? []).map((field) =>
        field.options ? (
          <div key={field.name} className="space-y-1.5">
            <label htmlFor={`f-${field.name}`} className="block text-sm font-medium">
              {field.label}
            </label>
            <select
              id={`f-${field.name}`}
              name={field.name}
              required={field.required}
              className="w-full rounded-md border border-border bg-background px-3 py-2 text-sm"
            >
              {!field.required && <option value="">Keep current</option>}
              {field.options.map((o) => (
                <option key={o.value} value={o.value}>
                  {o.label}
                </option>
              ))}
            </select>
            {state.fieldErrors?.[field.name]?.[0] && (
              <p className="text-xs text-red-400">{state.fieldErrors[field.name][0]}</p>
            )}
          </div>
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
      <div className="flex gap-2">
        <Button type="submit" loading={pending} variant={action.danger ? "danger" : "primary"}>
          Confirm
        </Button>
        <Button type="button" variant="ghost" onClick={onDone}>
          Cancel
        </Button>
      </div>
    </form>
  );
}
