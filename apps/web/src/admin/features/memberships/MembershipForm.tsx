"use client";

import { useActionState } from "react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import type { ActionState } from "@/admin/lib/api/action-state";
import { createMembershipAction } from "./actions";

type Props = { customerId?: string; plans: { value: string; label: string }[] };

export function MembershipForm({ customerId, plans }: Props) {
  const [state, action, pending] = useActionState<ActionState, FormData>(
    createMembershipAction,
    {},
  );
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
        label="Customer ID"
        name="customer_id"
        defaultValue={customerId}
        required
        maxLength={26}
        hint="Open the customer and use Create membership to fill this in."
        error={err("customer_id")}
      />
      <div className="space-y-1.5">
        <label htmlFor="plan_id" className="block text-sm font-medium">
          Plan
        </label>
        <select
          id="plan_id"
          name="plan_id"
          required
          className="w-full rounded-md border border-border bg-background px-3 py-2 text-sm"
        >
          {plans.map((p) => (
            <option key={p.value} value={p.value}>
              {p.label}
            </option>
          ))}
        </select>
        {err("plan_id") && <p className="text-xs text-red-400">{err("plan_id")}</p>}
      </div>
      <div className="space-y-1.5">
        <label htmlFor="status" className="block text-sm font-medium">
          Start as
        </label>
        <select
          id="status"
          name="status"
          defaultValue="active"
          className="w-full rounded-md border border-border bg-background px-3 py-2 text-sm"
        >
          <option value="active">Active now</option>
          <option value="pending">Pending (activate later)</option>
        </select>
      </div>
      <Field
        label="Start date (optional)"
        name="starts_at"
        type="date"
        hint="Up to one year ahead. Leave empty to start today."
        error={err("starts_at")}
      />
      <Button type="submit" loading={pending}>
        Create membership
      </Button>
    </form>
  );
}
