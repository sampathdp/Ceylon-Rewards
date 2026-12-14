"use client";

import { useActionState } from "react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import { Alert } from "@/admin/components/ui/Form";
import { ModalFooter } from "@/admin/components/ui/Modal";
import type { ActionState } from "@/admin/lib/api/action-state";

/** MFA reset for one admin, shown in a dialog; asks for the acting admin's own password. */
export function MfaResetEditor({
  action,
  onClose,
}: {
  action: (state: ActionState, form: FormData) => Promise<ActionState>;
  onClose: () => void;
}) {
  const [state, submit, pending] = useActionState(action, {});

  return (
    <form action={submit} className="space-y-4" autoComplete="off">
      <Alert tone="warn">
        Use only after confirming the colleague’s identity. Their MFA access is removed and they
        must set it up at next sign in.
      </Alert>
      {state.error && <Alert>{state.error}</Alert>}
      {state.ok && <Alert tone="ok">MFA reset recorded.</Alert>}
      <Field
        label="Your current password"
        name="current_password"
        type="password"
        required
        autoComplete="current-password"
        error={state.fieldErrors?.current_password?.[0]}
      />
      <ModalFooter>
        <Button type="button" variant="ghost" onClick={onClose}>
          Close
        </Button>
        <Button type="submit" variant="danger" loading={pending}>
          Reset MFA
        </Button>
      </ModalFooter>
    </form>
  );
}
