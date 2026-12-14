"use client";

import { useActionState } from "react";
import { BadgeCheck } from "lucide-react";
import { Button, LinkButton } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import { Alert, FormCard, FormSection, Full, SelectField } from "@/admin/components/ui/Form";
import type { ActionState } from "@/admin/lib/api/action-state";
import { createMembershipAction } from "./actions";
import { CustomerPicker } from "./CustomerPicker";

type Props = { customerId?: string; plans: { value: string; label: string }[] };

export function MembershipForm({ customerId, plans }: Props) {
  const [state, action, pending] = useActionState<ActionState, FormData>(
    createMembershipAction,
    {},
  );
  const err = (name: string) => state.fieldErrors?.[name]?.[0];

  return (
    <FormCard
      action={action}
      banner={state.error && <Alert>{state.error}</Alert>}
      footer={
        <>
          <LinkButton href="/memberships" variant="ghost">
            Cancel
          </LinkButton>
          <Button type="submit" loading={pending}>
            {!pending && <BadgeCheck className="size-4" aria-hidden />}
            Create membership
          </Button>
        </>
      }
    >
      <FormSection title="Member">
        <Full>
          <CustomerPicker initialId={customerId} error={err("customer_id")} />
        </Full>
      </FormSection>
      <FormSection title="Plan & start">
        <Full>
          <SelectField label="Plan" name="plan_id" required error={err("plan_id")}>
            {plans.map((p) => (
              <option key={p.value} value={p.value}>
                {p.label}
              </option>
            ))}
          </SelectField>
        </Full>
        <SelectField label="Start as" name="status" defaultValue="active">
          <option value="active">Active now</option>
          <option value="pending">Pending (activate later)</option>
        </SelectField>
        <Field
          label="Start date (optional)"
          name="starts_at"
          type="date"
          hint="Up to one year ahead. Empty starts today."
          error={err("starts_at")}
        />
      </FormSection>
    </FormCard>
  );
}
