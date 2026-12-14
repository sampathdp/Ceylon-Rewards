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
  GroupError,
  TextareaField,
} from "@/admin/components/ui/Form";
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
    <FormCard
      action={submit}
      width="lg"
      banner={
        state.error ? (
          <Alert>{state.error}</Alert>
        ) : state.ok && partner ? (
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
      <FormSection title="Business">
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
          label="Legal name"
          name="legal_name"
          defaultValue={partner?.legal_name ?? ""}
          maxLength={200}
          error={err("legal_name")}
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
          label="Website"
          name="website_url"
          type="url"
          defaultValue={partner?.website_url ?? ""}
          maxLength={255}
          placeholder="https://"
          error={err("website_url")}
        />
        <Full>
          <TextareaField
            label="Description"
            name="description"
            rows={5}
            maxLength={5000}
            defaultValue={partner?.description ?? ""}
            error={err("description")}
          />
        </Full>
      </FormSection>

      <FormSection title="Categories" sub="Choose up to 5.">
        {categories.map((c) => (
          <CheckField
            key={c.id}
            name="category_ids"
            value={c.id}
            defaultChecked={selected.has(c.id)}
            label={c.name}
          />
        ))}
        <Full>
          <GroupError>{err("category_ids") ?? err("category_ids.0")}</GroupError>
        </Full>
      </FormSection>

      <FormSection title="Visibility">
        <CheckField
          name="is_featured"
          defaultChecked={partner?.is_featured}
          label="Featured"
          description="Highlighted on the public site."
        />
      </FormSection>
    </FormCard>
  );
}
