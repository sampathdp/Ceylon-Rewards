"use client";

import { useActionState } from "react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import type { ActionState } from "@/admin/lib/api/action-state";

type Props = {
  action: (state: ActionState, form: FormData) => Promise<ActionState>;
};

/** Inline "set a new password" for one row of the admin list. */
export function PasswordResetEditor({ action }: Props) {
  const [state, submit, pending] = useActionState(action, {});
  const err = (name: string) => state.fieldErrors?.[name]?.[0];

  return (
    <details>
      <summary className="cursor-pointer text-accent">Reset password</summary>
      <form action={submit} className="mt-3 max-w-sm space-y-3" autoComplete="off">
        {state.error && (
          <p role="alert" className="text-sm text-red-400">
            {state.error}
          </p>
        )}
        {state.ok && (
          <p className="text-sm text-emerald-300">
            Password changed. Their other sessions were signed out.
          </p>
        )}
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
        <Button type="submit" loading={pending}>
          Set password
        </Button>
      </form>
    </details>
  );
}
