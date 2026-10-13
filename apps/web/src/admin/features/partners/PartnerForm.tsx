"use client";

import { useActionState } from "react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import type { ActionState } from "@/admin/lib/api/action-state";
import type { Category, PartnerRow } from "./types";

type Props = {
  categories: Category[];
  partner?: PartnerRow;
  /** Bound server action: create, or update with the id already applied. */
  action: (state: ActionState, form: FormData) => Promise<ActionState>;
  submitLabel: string;
};

export function PartnerForm({ categories, partner, action, submitLabel }: Props) {
  const [state, submit, pending] = useActionState(action, {});
  const err = (name: string) => state.fieldErrors?.[name]?.[0];
  const selected = new Set(partner?.categories?.map((c) => c.id) ?? []);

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
      {state.ok && partner && <p className="text-sm text-emerald-300">Saved.</p>}
      <Field
        label="Business name"
        name="business_name"
        defaultValue={partner?.business_name}
        required
        minLength={2}
        maxLength={150}
        error={err("business_name")}
      />
      <Field
        label="Slug"
        name="slug"
        defaultValue={partner?.slug}
        maxLength={120}
        pattern="[a-z0-9]+(-[a-z0-9]+)*"
        hint={
          partner
            ? "Part of the public address. Change with care."
            : "Part of the public address. Leave empty to generate from the name."
        }
        error={err("slug")}
      />
      <Field
        label="Legal name"
        name="legal_name"
        defaultValue={partner?.legal_name ?? ""}
        maxLength={200}
        error={err("legal_name")}
      />
      <Field
        label="Website"
        name="website_url"
        type="url"
        defaultValue={partner?.website_url ?? ""}
        maxLength={255}
        error={err("website_url")}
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
          defaultValue={partner?.description ?? ""}
          className="w-full rounded-md border border-border bg-background px-3 py-2 text-sm outline-none focus:border-accent"
        />
        {err("description") && <p className="text-xs text-red-400">{err("description")}</p>}
      </div>
      <fieldset className="space-y-2">
        <legend className="text-sm font-medium">Categories (up to 5)</legend>
        <div className="grid gap-2 sm:grid-cols-2">
          {categories.map((c) => (
            <label key={c.id} className="flex items-center gap-2 text-sm">
              <input
                type="checkbox"
                name="category_ids"
                value={c.id}
                defaultChecked={selected.has(c.id)}
              />
              {c.name}
            </label>
          ))}
        </div>
        {(err("category_ids") || err("category_ids.0")) && (
          <p className="text-xs text-red-400">{err("category_ids") ?? err("category_ids.0")}</p>
        )}
      </fieldset>
      <label className="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_featured" defaultChecked={partner?.is_featured} />
        Featured on the public site
      </label>
      <Button type="submit" loading={pending}>
        {submitLabel}
      </Button>
    </form>
  );
}
