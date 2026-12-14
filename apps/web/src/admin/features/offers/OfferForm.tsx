"use client";

import { useActionState } from "react";
import { Save } from "lucide-react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import {
  Alert,
  CheckField,
  FormCard,
  FormSection,
  Full,
  TextareaField,
} from "@/admin/components/ui/Form";
import type { ActionState } from "@/admin/lib/api/action-state";
import { isoToLocal } from "@/admin/lib/format";
import type { OfferRow } from "./types";

type Props = {
  action: (state: ActionState, form: FormData) => Promise<ActionState>;
  submitLabel: string;
  offer?: OfferRow;
  /** Create only: the partner the offer belongs to. */
  partnerId?: string;
  partnerName?: string;
};

export function OfferForm({ action, submitLabel, offer, partnerId, partnerName }: Props) {
  const [state, submit, pending] = useActionState(action, {});
  const err = (name: string) => state.fieldErrors?.[name]?.[0];

  return (
    <FormCard
      action={submit}
      width="lg"
      banner={
        state.error ? (
          <Alert>{state.error}</Alert>
        ) : state.ok && offer ? (
          <Alert tone="ok">Saved.</Alert>
        ) : undefined
      }
      footer={
        <Button type="submit" loading={pending}>
          {!pending && <Save className="size-4" aria-hidden />}
          {submitLabel}
        </Button>
      }
    >
      <FormSection title="Offer">
        {!offer && (
          <Full>
            <Field
              label={partnerName ? `Partner: ${partnerName}` : "Partner ID"}
              name="partner_id"
              defaultValue={partnerId}
              required
              maxLength={26}
              readOnly={Boolean(partnerName)}
              hint={partnerName ? undefined : "Open a partner and use Add offer to fill this in."}
              error={err("partner_id")}
            />
          </Full>
        )}
        <Field
          label="Title"
          name="title"
          defaultValue={offer?.title}
          required
          minLength={2}
          maxLength={150}
          error={err("title")}
        />
        <Field
          label="Summary"
          name="summary"
          defaultValue={offer?.summary ?? ""}
          maxLength={300}
          error={err("summary")}
        />
        <Full>
          <TextareaField
            label="Description"
            name="description"
            rows={5}
            maxLength={5000}
            defaultValue={offer?.description ?? ""}
            error={err("description")}
          />
        </Full>
      </FormSection>

      <FormSection title="Call to action">
        <Field
          label="Button label"
          name="cta_label"
          defaultValue={offer?.cta_label ?? ""}
          maxLength={60}
          error={err("cta_label")}
        />
        <Field
          label="Button link"
          name="cta_url"
          type="url"
          defaultValue={offer?.cta_url ?? ""}
          maxLength={255}
          placeholder="https://"
          error={err("cta_url")}
        />
      </FormSection>

      <FormSection title="Schedule & display">
        <Field
          label="Starts (Sri Lanka time)"
          name="starts_at"
          type="datetime-local"
          defaultValue={isoToLocal(offer?.starts_at)}
          hint="Empty means now."
          error={err("starts_at")}
        />
        <Field
          label="Ends (optional)"
          name="ends_at"
          type="datetime-local"
          defaultValue={isoToLocal(offer?.ends_at)}
          error={err("ends_at")}
        />
        <Field
          label="Display order"
          name="display_order"
          type="number"
          min={0}
          max={65535}
          defaultValue={offer?.display_order ?? 0}
          hint="Lower numbers show first."
          error={err("display_order")}
        />
        <div className="self-end">
          <CheckField
            name="is_featured"
            defaultChecked={offer?.is_featured}
            label="Featured on the public site"
          />
        </div>
      </FormSection>
    </FormCard>
  );
}
