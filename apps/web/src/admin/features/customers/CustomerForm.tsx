"use client";

import { useActionState } from "react";
import { UserPlus } from "lucide-react";
import { Button, LinkButton } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import { Alert, CheckField, FormCard, FormSection, Full, GroupError } from "@/admin/components/ui/Form";
import type { ActionState } from "@/admin/lib/api/action-state";
import { createCustomerAction } from "./actions";

/** The registration details, entered by staff. The customer ID is generated when you save. */
export function CustomerForm() {
  const [state, action, pending] = useActionState<ActionState, FormData>(createCustomerAction, {});
  const err = (name: string) => state.fieldErrors?.[name]?.[0];

  return (
    <FormCard
      action={action}
      autoComplete="off"
      banner={state.error && <Alert>{state.error}</Alert>}
      footer={
        <>
          <LinkButton href="/customers" variant="ghost">
            Cancel
          </LinkButton>
          <Button type="submit" loading={pending}>
            {!pending && <UserPlus className="size-4" aria-hidden />}
            Create customer
          </Button>
        </>
      }
    >
      <FormSection title="Personal details">
        <Field label="First name" name="first_name" required maxLength={100} error={err("first_name")} />
        <Field label="Last name" name="last_name" required maxLength={100} error={err("last_name")} />
        <Field label="Email" name="email" type="email" required maxLength={254} error={err("email")} />
        <Field
          label="Mobile number"
          name="phone"
          type="tel"
          required
          placeholder="+94771234567"
          hint="International format. Not checked by SMS: confirm it with the customer."
          error={err("phone")}
        />
      </FormSection>

      <FormSection title="Account">
        <Field
          label="Temporary password"
          name="password"
          type="password"
          required
          autoComplete="new-password"
          hint="Share it privately. They can set their own with Forgot password."
          error={err("password")}
        />
        <Field
          label="Photo (optional)"
          name="photo"
          type="file"
          accept="image/jpeg,image/png,image/webp"
          hint="Clear face photo, JPEG/PNG/WebP, up to 2 MB. Shown to partners on scan."
          error={err("photo")}
          className="file:mr-3 file:rounded-md file:border-0 file:bg-[var(--bg-2)] file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[var(--tx-0)]"
        />
      </FormSection>

      <FormSection title="Consent">
        <CheckField name="marketing_opt_in" label="Marketing" description="The customer agrees to receive offers and news." />
        <CheckField
          name="terms_accepted"
          required
          label="Terms accepted"
          description="The customer accepted the terms and privacy policy."
        />
        <Full>
          <GroupError>{err("terms_accepted")}</GroupError>
        </Full>
      </FormSection>
    </FormCard>
  );
}
