"use client";

import { useActionState } from "react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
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
    <form
      action={submit}
      className="max-w-2xl space-y-4 rounded-lg border border-border bg-surface p-5"
    >
      {state.error && (
        <p role="alert" className="text-sm text-red-400">
          {state.error}
        </p>
      )}
      {state.ok && offer && <p className="text-sm text-emerald-300">Saved.</p>}
      {!offer && (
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
      <div className="space-y-1.5">
        <label htmlFor="description" className="block text-sm font-medium">
          Description
        </label>
        <textarea
          id="description"
          name="description"
          rows={5}
          maxLength={5000}
          defaultValue={offer?.description ?? ""}
          className="w-full rounded-md border border-border bg-background px-3 py-2 text-sm outline-none focus:border-accent"
        />
        {err("description") && <p className="text-xs text-red-400">{err("description")}</p>}
      </div>
      <div className="grid gap-4 sm:grid-cols-2">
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
          error={err("cta_url")}
        />
      </div>
      <div className="grid gap-4 sm:grid-cols-2">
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
      </div>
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
      <label className="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_featured" defaultChecked={offer?.is_featured} />
        Featured on the public site
      </label>
      <Button type="submit" loading={pending}>
        {submitLabel}
      </Button>
    </form>
  );
}
