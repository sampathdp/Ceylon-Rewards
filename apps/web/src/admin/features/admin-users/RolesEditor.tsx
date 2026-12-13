"use client";

import { useActionState } from "react";
import { Button } from "@/admin/components/ui/Button";
import { Alert } from "@/admin/components/ui/Form";
import { ModalFooter } from "@/admin/components/ui/Modal";
import type { ActionState } from "@/admin/lib/api/action-state";
import { RoleCheckboxes } from "./RoleCheckboxes";
import type { RoleRow } from "./types";

type Props = {
  userId: string;
  roles: RoleRow[];
  selected: string[];
  action: (state: ActionState, form: FormData) => Promise<ActionState>;
  onClose: () => void;
};

/** Role editor for one admin, shown in a dialog. */
export function RolesEditor({ userId, roles, selected, action, onClose }: Props) {
  const [state, submit, pending] = useActionState(action, {});

  return (
    <form action={submit} className="space-y-4">
      {state.error && <Alert>{state.error}</Alert>}
      {state.ok && <Alert tone="ok">Roles saved.</Alert>}
      <RoleCheckboxes roles={roles} selected={selected} idPrefix={`r-${userId}`} />
      <ModalFooter>
        <Button type="button" variant="ghost" onClick={onClose}>
          Close
        </Button>
        <Button type="submit" loading={pending}>
          Save roles
        </Button>
      </ModalFooter>
    </form>
  );
}
