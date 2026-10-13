"use client";

import { useActionState } from "react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import type { ActionState } from "@/admin/lib/api/action-state";
import { createAdminUserAction } from "./actions";
import { RoleCheckboxes } from "./RoleCheckboxes";
import type { RoleRow } from "./types";

export function AdminUserForm({ roles }: { roles: RoleRow[] }) {
  const [state, action, pending] = useActionState<ActionState, FormData>(createAdminUserAction, {});
  const err = (name: string) => state.fieldErrors?.[name]?.[0];

  return (
    <form
      action={action}
      className="max-w-xl space-y-4 rounded-lg border border-border bg-surface p-5"
    >
      {state.error && (
        <p role="alert" className="text-sm text-red-400">
          {state.error}
        </p>
      )}
      <Field
        label="Display name"
        name="display_name"
        required
        maxLength={150}
        error={err("display_name")}
      />
      <Field
        label="Job title (optional)"
        name="job_title"
        maxLength={100}
        error={err("job_title")}
      />
      <Field
        label="Email"
        name="email"
        type="email"
        required
        autoComplete="off"
        error={err("email")}
      />
      <Field
        label="Temporary password"
        name="password"
        type="password"
        required
        autoComplete="new-password"
        hint="At least 8 characters. Share it securely and ask them to change it after signing in."
        error={err("password")}
      />
      <RoleCheckboxes roles={roles} idPrefix="new" />
      {(err("roles") || err("roles.0")) && (
        <p className="text-xs text-red-400">{err("roles") ?? err("roles.0")}</p>
      )}
      <Button type="submit" loading={pending}>
        Create admin
      </Button>
    </form>
  );
}
