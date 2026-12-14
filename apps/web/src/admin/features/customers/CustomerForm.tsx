"use client";

import { useActionState, useEffect, useState } from "react";
import { ArrowRight, Building2, UserPlus } from "lucide-react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import {
  Alert,
  CheckField,
  FormSection,
  Full,
  GroupError,
  SelectField,
} from "@/admin/components/ui/Form";
import type { ActionState } from "@/admin/lib/api/action-state";
import { createCustomerAction } from "./actions";

export type CustomerOrganization = {
  id: string;
  name: string;
  is_platform: boolean;
  status?: string;
};

type Props = {
  /** Organizations the admin may add members to. Empty: the account joins the platform organization. */
  organizations?: CustomerOrganization[];
  /** Preselected organization public id (e.g. when opened from an organization page). */
  defaultOrganization?: string;
  /** May sell a membership: platform members then go straight on to choosing a plan. */
  canSellMembership?: boolean;
  onCancel: () => void;
  /** Called after an organization member was saved and the dialog can close (platform members move on to a plan). */
  onDone: () => void;
};

/** What happens after saving, for the chosen organization. */
function NextStep({
  organization,
  sells,
}: {
  organization?: CustomerOrganization;
  sells: boolean;
}) {
  const platform = !organization || organization.is_platform;
  const steps = platform
    ? sells
      ? [
          "Account is created",
          "You choose a membership plan",
          "The next card from stock is assigned",
        ]
      : ["Account is created", "A membership can be sold from Memberships"]
    : [
        "Account is created in this organization",
        `They apply to ${organization.name} from their account`,
        "On approval, the next card from its stock is assigned",
      ];

  return (
    <div className="rounded-xl border border-[var(--line)] bg-[var(--bg-2)]/50 p-4">
      <p className="mb-3 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-[var(--tx-2)]">
        <ArrowRight className="size-3.5" aria-hidden /> What happens next
      </p>
      <ol className="space-y-2">
        {steps.map((step, i) => (
          <li key={step} className="flex items-start gap-2.5 text-[13px] text-[var(--tx-1)]">
            <span className="grid size-5 shrink-0 place-items-center rounded-full border border-[var(--line)] text-[11px] font-semibold text-[var(--tx-0)]">
              {i + 1}
            </span>
            <span className="pt-px">{step}</span>
          </li>
        ))}
      </ol>
    </div>
  );
}

/** The registration details, entered by staff. The customer ID is generated when you save. */
export function CustomerForm({
  organizations = [],
  defaultOrganization,
  canSellMembership = false,
  onCancel,
  onDone,
}: Props) {
  const [state, action, pending] = useActionState<ActionState, FormData>(createCustomerAction, {});
  const err = (name: string) => state.fieldErrors?.[name]?.[0];
  // The platform is always allowed; an empty id lets the API pick it when it is not in the admin's list.
  const choices: CustomerOrganization[] =
    organizations.length === 0 || organizations.some((o) => o.is_platform)
      ? organizations
      : [{ id: "", name: "Ceylon Rewards", is_platform: true }, ...organizations];
  const initial =
    choices.find((o) => o.id === defaultOrganization) ??
    choices.find((o) => o.is_platform) ??
    choices[0];
  const [selectedId, setSelectedId] = useState(initial?.id ?? "");
  const selected = choices.find((o) => o.id === selectedId);
  const continueToMembership = canSellMembership && (!selected || selected.is_platform);

  useEffect(() => {
    if (state.ok) onDone();
  }, [state.ok, onDone]);

  return (
    // Bleeds to the dialog edges so the sections and footer line up with its header.
    <form action={action} autoComplete="off" className="-m-[22px]">
      {state.error && (
        <div className="px-5 pt-5">
          <Alert>{state.error}</Alert>
        </div>
      )}
      <div className="divide-y divide-[var(--line-soft)]">
        {continueToMembership ? (
          <input type="hidden" name="next" value="membership" />
        ) : (
          <input type="hidden" name="stay" value="1" />
        )}
        <FormSection
          title="Organization"
          sub="The organization this member belongs to. It decides which plans and cards they can get."
        >
          {choices.length > 0 ? (
            <SelectField
              label="Organization"
              name="organization"
              value={selectedId}
              onChange={(e) => setSelectedId(e.target.value)}
              error={err("organization")}
              hint={
                selected?.is_platform
                  ? "Ceylon Rewards members, registered on the main website."
                  : undefined
              }
            >
              {choices.map((o) => (
                <option key={o.id} value={o.id}>
                  {o.name}
                  {o.is_platform
                    ? " (platform)"
                    : o.status && o.status !== "active"
                      ? ` (${o.status})`
                      : ""}
                </option>
              ))}
            </SelectField>
          ) : (
            <div className="space-y-1.5">
              <p className="text-[11px] font-semibold uppercase tracking-wider text-[var(--tx-2)]">
                Organization
              </p>
              <p className="flex items-center gap-2 rounded-lg border border-[var(--line)] px-3 py-2.5 text-[13px] text-[var(--tx-1)]">
                <Building2 className="size-4 text-[var(--tx-2)]" aria-hidden /> Platform
                organization
              </p>
            </div>
          )}
          <NextStep organization={selected} sells={canSellMembership} />
        </FormSection>

        <FormSection title="Personal details">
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
          <CheckField
            name="marketing_opt_in"
            label="Marketing"
            description="The customer agrees to receive offers and news."
          />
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
      </div>
      <div className="flex flex-wrap items-center justify-end gap-2 border-t border-[var(--line)] bg-[var(--bg-2)]/40 px-5 py-3.5">
        <Button type="button" variant="ghost" onClick={onCancel}>
          Cancel
        </Button>
        <Button type="submit" loading={pending}>
          {!pending && <UserPlus className="size-4" aria-hidden />}
          {continueToMembership ? "Create and choose plan" : "Add member"}
        </Button>
      </div>
    </form>
  );
}
