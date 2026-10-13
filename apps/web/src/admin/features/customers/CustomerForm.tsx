"use client";

import { useActionState } from "react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import type { ActionState } from "@/admin/lib/api/action-state";
import { createCustomerAction } from "./actions";

/** The registration details, entered by staff. The customer ID is generated when you save. */
export function CustomerForm() {
  const [state, action, pending] = useActionState<ActionState, FormData>(createCustomerAction, {});
  const err = (name: string) => state.fieldErrors?.[name]?.[0];

  return (
    <form
      action={action}
      className="max-w-xl space-y-4 rounded-lg border border-border bg-surface p-5"
      autoComplete="off"
    >
      {state.error && (
        <p role="alert" className="text-sm text-red-400">
          {state.error}
        </p>
      )}
      <div className="grid gap-4 sm:grid-cols-2">
        <Field
          label="First name"
          name="first_name"
          required
          maxLength={100}
          error={err("first_name")}
        />
        <Field
          label="Last name"
          name="last_name"
          required
          maxLength={100}
          error={err("last_name")}
        />
      </div>
      <Field
        label="Email"
        name="email"
        type="email"
        required
        maxLength={254}
        error={err("email")}
      />
      <Field
        label="Mobile number"
        name="phone"
        type="tel"
        required
        placeholder="+94771234567"
        hint="International format. It is not checked by SMS: you are confirming it with the customer."
        error={err("phone")}
      />
      <Field
        label="Temporary password"
        name="password"
        type="password"
        required
        autoComplete="new-password"
        hint="Share it with the customer privately. They can set their own with Forgot password."
        error={err("password")}
      />
      <Field
        label="Photo (optional)"
        name="photo"
        type="file"
        accept="image/jpeg,image/png,image/webp"
        hint="A clear face photo, JPEG, PNG or WebP, up to 2 MB. It is shown to partners when the card is scanned."
        error={err("photo")}
      />
      <div className="space-y-2 text-sm">
        <label className="flex items-start gap-2">
          <input type="checkbox" name="marketing_opt_in" className="mt-1" />
          <span>The customer agrees to receive offers and news.</span>
        </label>
        <label className="flex items-start gap-2">
          <input type="checkbox" name="terms_accepted" required className="mt-1" />
          <span>The customer accepted the terms and privacy policy.</span>
        </label>
        {err("terms_accepted") && <p className="text-xs text-red-400">{err("terms_accepted")}</p>}
      </div>
      <Button type="submit" loading={pending}>
        Create customer
      </Button>
    </form>
  );
}
