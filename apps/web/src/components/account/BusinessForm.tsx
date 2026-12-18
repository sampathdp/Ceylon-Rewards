"use client";

import { useState } from "react";
import { Button } from "@/components/ui/Button";
import { Field, FormMessage } from "@/components/ui/Field";
import { ApiError } from "@/lib/api/errors";
import { getCategories, type ApiCategory } from "@/lib/api/public";
import { useApi } from "@/lib/api/use-api";
import { saveMyBusiness, type MyBusiness } from "@/lib/account/business";
import { firstFieldError } from "@/lib/account/format";

const label = "mb-2 block text-[11px] font-semibold uppercase tracking-[0.22em] text-muted";
const control =
  "w-full rounded-2xl border border-line bg-surface px-5 py-4 text-base outline-none transition-colors hover:border-line-strong focus:border-gold aria-[invalid=true]:border-red-400/70";

/** Create (POST) or edit (PATCH) the member's own business. New businesses wait for admin approval. */
export function BusinessForm({
  business,
  onSaved,
}: {
  business: MyBusiness | null;
  onSaved: (saved: MyBusiness) => void;
}) {
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [message, setMessage] = useState<{ tone: "success" | "error"; text: string } | null>(null);
  const [busy, setBusy] = useState(false);
  const categories = useApi<ApiCategory[]>(getCategories, "/public/categories");

  async function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    const text = (name: string) => String(f.get(name) ?? "").trim();
    const category = text("category");
    setBusy(true);
    setErrors({});
    setMessage(null);
    try {
      const saved = await saveMyBusiness(
        {
          business_name: text("business_name"),
          legal_name: text("legal_name") || null,
          description: text("description") || null,
          website_url: text("website_url") || null,
          contact_phone: text("contact_phone") || null,
          contact_email: text("contact_email") || null,
          category_ids: category ? [category] : [],
        },
        business !== null,
      );
      setMessage({
        tone: "success",
        text:
          business === null
            ? "Thank you. Your business was submitted and is waiting for approval."
            : "Your business details were saved.",
      });
      onSaved(saved);
    } catch (error) {
      if (error instanceof ApiError && error.status === 422) {
        setErrors(error.errors);
        setMessage({ tone: "error", text: "Please check the highlighted fields." });
      } else if (error instanceof ApiError && error.status === 429) {
        setMessage({
          tone: "error",
          text: "Too many changes. Please wait a minute and try again.",
        });
      } else if (error instanceof ApiError && (error.status === 403 || error.status === 409)) {
        setMessage({ tone: "error", text: error.message });
      } else {
        setMessage({ tone: "error", text: "We could not save your business. Please try again." });
      }
    } finally {
      setBusy(false);
    }
  }

  const categoryError = firstFieldError(errors, "category_ids");
  const descriptionError = firstFieldError(errors, "description");

  return (
    <form onSubmit={onSubmit} noValidate className="grid gap-5 sm:grid-cols-2">
      <Field
        name="business_name"
        label="Business name"
        defaultValue={business?.business_name ?? ""}
        required
        maxLength={150}
        className="sm:col-span-2"
        error={firstFieldError(errors, "business_name")}
      />
      <Field
        name="legal_name"
        label="Legal name"
        defaultValue={business?.legal_name ?? ""}
        maxLength={200}
        error={firstFieldError(errors, "legal_name")}
      />
      <div>
        <label htmlFor="f-category" className={label}>
          Category
        </label>
        <select
          id="f-category"
          name="category"
          // Remount once the list arrives so the saved category is selected.
          key={categories.data ? "loaded" : "loading"}
          defaultValue={business?.categories?.[0]?.id ?? ""}
          disabled={categories.loading}
          aria-invalid={categoryError ? true : undefined}
          className={control}
        >
          <option value="">{categories.loading ? "Loading categories…" : "Not set"}</option>
          {(categories.data ?? []).map((c) => (
            <option key={c.id} value={c.id}>
              {c.name}
            </option>
          ))}
        </select>
        {categoryError && <p className="mt-2 text-sm text-red-300">{categoryError}</p>}
      </div>
      <div className="sm:col-span-2">
        <label htmlFor="f-description" className={label}>
          About your business
        </label>
        <textarea
          id="f-description"
          name="description"
          rows={5}
          maxLength={5000}
          defaultValue={business?.description ?? ""}
          aria-invalid={descriptionError ? true : undefined}
          className={control}
        />
        {descriptionError && <p className="mt-2 text-sm text-red-300">{descriptionError}</p>}
      </div>
      <Field
        name="website_url"
        label="Website"
        type="url"
        placeholder="https://"
        defaultValue={business?.website_url ?? ""}
        error={firstFieldError(errors, "website_url")}
      />
      <Field
        name="contact_phone"
        label="Contact phone"
        type="tel"
        placeholder="+94771234567"
        defaultValue={business?.contact_phone ?? ""}
        error={firstFieldError(errors, "contact_phone")}
      />
      <Field
        name="contact_email"
        label="Contact email"
        type="email"
        defaultValue={business?.contact_email ?? ""}
        hint="Only used by Ceylon Rewards to reach you about this application."
        className="sm:col-span-2"
        error={firstFieldError(errors, "contact_email")}
      />
      {message && (
        <div className="sm:col-span-2">
          <FormMessage tone={message.tone}>{message.text}</FormMessage>
        </div>
      )}
      <div className="sm:col-span-2">
        <Button type="submit" disabled={busy}>
          {busy ? "Saving…" : business === null ? "Submit for approval" : "Save changes"}
        </Button>
      </div>
    </form>
  );
}
