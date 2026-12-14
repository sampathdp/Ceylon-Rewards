"use client";

import { useActionState } from "react";
import { UserCog } from "lucide-react";
import { Button, LinkButton } from "@/admin/components/ui/Button";
import { Alert, FormCard, FormSection, Full, GroupError } from "@/admin/components/ui/Form";
import { Field } from "@/admin/components/ui/Field";
import type { ActionState } from "@/admin/lib/api/action-state";
import { createAdminUserAction } from "./actions";
import { RoleCheckboxes } from "./RoleCheckboxes";
import type { RoleRow } from "./types";

export function AdminUserForm({ roles }: { roles: RoleRow[] }) {
  const [state, action, pending] = useActionState<ActionState, FormData>(createAdminUserAction, {});
  const err = (name: string) => state.fieldErrors?.[name]?.[0];

  return (
    <FormCard
      action={action}
      banner={state.error && <Alert>{state.error}</Alert>}
      footer={
        <>
          <LinkButton href="/admin-users" variant="ghost">
            Cancel
          </LinkButton>
          <Button type="submit" loading={pending}>
            {!pending && <UserCog className="size-4" aria-hidden />}
            Create admin
          </Button>
        </>
      }
    >
      <FormSection title="Profile">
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
      </FormSection>
      <FormSection title="Sign-in">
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
      </FormSection>
      <FormSection title="Roles" sub="Pick 1 to 5. Each role adds what it allows.">
        <Full>
          <RoleCheckboxes roles={roles} idPrefix="new" />
          <GroupError>{err("roles") ?? err("roles.0")}</GroupError>
        </Full>
      </FormSection>
    </FormCard>
  );
}
