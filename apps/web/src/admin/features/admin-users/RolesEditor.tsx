"use client";

import { useActionState } from "react";
import { Button } from "@/admin/components/ui/Button";
import type { ActionState } from "@/admin/lib/api/action-state";
import { RoleCheckboxes } from "./RoleCheckboxes";
import type { RoleRow } from "./types";

type Props = {
  userId: string;
  roles: RoleRow[];
  selected: string[];
  action: (state: ActionState, form: FormData) => Promise<ActionState>;
};

/** Inline role editor for one row of the admin list. */
export function RolesEditor({ userId, roles, selected, action }: Props) {
  const [state, submit, pending] = useActionState(action, {});

  return (
    <details>
      <summary className="cursor-pointer text-accent">Edit roles</summary>
      <form action={submit} className="mt-3 max-w-sm space-y-3">
        {state.error && (
          <p role="alert" className="text-sm text-red-400">
            {state.error}
          </p>
        )}
        {state.ok && <p className="text-sm text-emerald-300">Saved.</p>}
        <RoleCheckboxes roles={roles} selected={selected} idPrefix={`r-${userId}`} />
        <Button type="submit" loading={pending}>
          Save roles
        </Button>
      </form>
    </details>
  );
}
