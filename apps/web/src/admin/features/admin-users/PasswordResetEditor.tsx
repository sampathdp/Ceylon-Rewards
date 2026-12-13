"use client";

import { useActionState } from "react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import { Alert } from "@/admin/components/ui/Form";
import { ModalFooter } from "@/admin/components/ui/Modal";
import type { ActionState } from "@/admin/lib/api/action-state";

type Props = {
  action: (state: ActionState, form: FormData) => Promise<ActionState>;
  onClose: () => void;
};

/** "Set a new password" for one admin, shown in a dialog. */
export function PasswordResetEditor({ action, onClose }: Props) {
  const [state, submit, pending] = useActionState(action, {});
  const err = (name: string) => state.fieldErrors?.[name]?.[0];

  return (
    <form action={submit} className="space-y-4" autoComplete="off">
      {state.error && <Alert>{state.error}</Alert>}
      {state.ok && <Alert tone="ok">Password changed. Their other sessions were signed out.</Alert>}
      <Field
        label="New password"
        name="password"
        type="password"
        required
        autoComplete="new-password"
        error={err("password")}
      />
      <Field
        label="Repeat new password"
        name="password_confirmation"
        type="password"
        required
        autoComplete="new-password"
        error={err("password_confirmation")}
      />
      <ModalFooter>
        <Button type="button" variant="ghost" onClick={onClose}>
          Close
        </Button>
        <Button type="submit" loading={pending}>
          Set password
        </Button>
      </ModalFooter>
    </form>
  );
}
