"use client";

import { useActionState } from "react";
import { KeyRound } from "lucide-react";
import { Button } from "@/admin/components/ui/Button";
import { Alert, FormCard, FormSection } from "@/admin/components/ui/Form";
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
    <FormCard
      action={action}
      width="sm"
      banner={
        state.error ? (
          <Alert>{state.error}</Alert>
        ) : state.ok ? (
          <Alert tone="ok">Password changed.</Alert>
        ) : undefined
      }
      footer={
        <Button type="submit" loading={pending}>
          {!pending && <KeyRound className="size-4" aria-hidden />}
          Change password
        </Button>
      }
    >
      <FormSection title="Password" cols={1}>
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
      </FormSection>
    </FormCard>
  );
}
