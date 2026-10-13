"use client";

import { useActionState } from "react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import type { ActionState } from "@/admin/lib/api/action-state";
import { changeMyPasswordAction } from "./actions";

export function ChangePasswordForm() {
  const [state, action, pending] = useActionState<ActionState, FormData>(
    changeMyPasswordAction,
    {},
  );
  const err = (name: string) => state.fieldErrors?.[name]?.[0];

  return (
    <form
      action={action}
      className="max-w-md space-y-4 rounded-lg border border-border bg-surface p-5"
    >
      {state.error && (
        <p role="alert" className="text-sm text-red-400">
          {state.error}
        </p>
      )}
      {state.ok && <p className="text-sm text-emerald-300">Password changed.</p>}
      <Field
        label="Current password"
        name="current_password"
        type="password"
        required
        autoComplete="current-password"
        error={err("current_password")}
      />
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
        Change password
      </Button>
    </form>
  );
}
