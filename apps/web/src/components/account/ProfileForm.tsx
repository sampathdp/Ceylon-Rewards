"use client";

import { useState } from "react";
import { Button } from "@/components/ui/Button";
import { Field, FormMessage } from "@/components/ui/Field";
import { ApiError } from "@/lib/api/errors";
import { getAllDistricts, type ApiDistrict } from "@/lib/api/public";
import { useApi } from "@/lib/api/use-api";
import { updateProfile } from "@/lib/auth/customer-client";
import { accountChanged } from "@/lib/auth/use-account";
import { firstFieldError } from "@/lib/account/format";
import type { MyProfile } from "@/lib/account/types";

const label = "mb-2 block text-[11px] font-semibold uppercase tracking-[0.22em] text-muted";
const control =
  "w-full rounded-2xl border border-line bg-surface px-5 py-4 text-base outline-none transition-colors hover:border-line-strong focus:border-gold aria-[invalid=true]:border-red-400/70";

/** Latest date of birth the API accepts (members must be at least 13). */
function maxBirthDate(): string {
  const d = new Date();
  d.setFullYear(d.getFullYear() - 13);
  return d.toISOString().slice(0, 10);
}

/**
 * Personal details the member can change themselves (PATCH /me). Email has its own
 * confirmed flow; membership and card details are managed by Ceylon Rewards.
 */
export function ProfileForm({ profile }: { profile: MyProfile }) {
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [message, setMessage] = useState<{ tone: "success" | "error"; text: string } | null>(null);
  const [busy, setBusy] = useState(false);
  const districts = useApi<ApiDistrict[]>(getAllDistricts, "/public/districts?all=1");

  async function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    const text = (name: string) => String(f.get(name) ?? "").trim();
    setBusy(true);
    setErrors({});
    setMessage(null);
    try {
      await updateProfile({
        first_name: text("first_name"),
        last_name: text("last_name"),
        phone: text("phone").replace(/[\s-]/g, "") || null,
        date_of_birth: text("date_of_birth") || null,
        address_line: text("address_line") || null,
        district: text("district") || null,
        marketing_opt_in: f.get("marketing_opt_in") === "on",
      });
      setMessage({ tone: "success", text: "Your details were saved." });
      accountChanged();
    } catch (error) {
      if (error instanceof ApiError && error.status === 422) {
        setErrors(error.errors);
        setMessage({ tone: "error", text: "Please check the highlighted fields." });
      } else if (error instanceof ApiError && error.status === 429) {
        setMessage({
          tone: "error",
          text: "Too many changes. Please wait a minute and try again.",
        });
      } else {
        setMessage({ tone: "error", text: "We could not save your details. Please try again." });
      }
    } finally {
      setBusy(false);
    }
  }

  const districtError = firstFieldError(errors, "district");

  return (
    <form onSubmit={onSubmit} noValidate className="grid gap-5 sm:grid-cols-2">
      <Field
        name="first_name"
        label="First name"
        autoComplete="given-name"
        defaultValue={profile.first_name ?? ""}
        required
        error={firstFieldError(errors, "first_name")}
      />
      <Field
        name="last_name"
        label="Last name"
        autoComplete="family-name"
        defaultValue={profile.last_name ?? ""}
        required
        error={firstFieldError(errors, "last_name")}
      />
      <Field
        name="phone"
        label="Mobile"
        type="tel"
        autoComplete="tel"
        defaultValue={profile.phone ?? ""}
        placeholder="+94771234567"
        hint="International format, starting with +94. Leave empty to remove."
        error={firstFieldError(errors, "phone")}
      />
      <Field
        name="date_of_birth"
        label="Date of birth"
        type="date"
        autoComplete="bday"
        min="1900-01-02"
        max={maxBirthDate()}
        defaultValue={profile.date_of_birth ?? ""}
        error={firstFieldError(errors, "date_of_birth")}
      />
      <Field
        name="address_line"
        label="Address"
        autoComplete="street-address"
        defaultValue={profile.address_line ?? ""}
        placeholder="No. 12, Galle Road, Colombo 03"
        maxLength={255}
        className="sm:col-span-2"
        error={firstFieldError(errors, "address_line")}
      />
      <div>
        <label htmlFor="f-district" className={label}>
          District
        </label>
        <select
          id="f-district"
          name="district"
          // Remount once the list arrives so the saved district is selected.
          key={districts.data ? "loaded" : "loading"}
          defaultValue={profile.district ?? ""}
          disabled={districts.loading}
          aria-invalid={districtError ? true : undefined}
          aria-describedby={districtError ? "f-district-err" : undefined}
          className={`${control} appearance-none bg-[url('data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%2216%22 height=%2216%22 viewBox=%220 0 24 24%22 fill=%22none%22 stroke=%22%23dfb74a%22 stroke-width=%222%22><path d=%22m6 9 6 6 6-6%22/></svg>')] bg-[length:16px] bg-[right_1.25rem_center] bg-no-repeat pr-12`}
        >
          <option value="">{districts.loading ? "Loading districts…" : "Not set"}</option>
          {(districts.data ?? []).map((d) => (
            <option key={d.slug} value={d.slug}>
              {d.name}
            </option>
          ))}
        </select>
        {districtError && (
          <p id="f-district-err" className="mt-2 text-sm text-red-300">
            {districtError}
          </p>
        )}
      </div>
      <label className="flex cursor-pointer items-start gap-3 self-end rounded-2xl border border-line bg-surface px-5 py-4 transition-colors hover:border-line-strong">
        <input
          type="checkbox"
          name="marketing_opt_in"
          defaultChecked={profile.marketing_opt_in ?? false}
          className="mt-0.5 size-4 shrink-0 accent-[#dfb74a]"
        />
        <span className="text-sm text-foreground/85">
          Send me news, new partners and member offers.
          <span className="mt-1 block text-xs text-muted">You can change this at any time.</span>
        </span>
      </label>
      {message && (
        <div className="sm:col-span-2">
          <FormMessage tone={message.tone}>{message.text}</FormMessage>
        </div>
      )}
      <div className="sm:col-span-2">
        <Button type="submit" disabled={busy}>
          {busy ? "Saving…" : "Save changes"}
        </Button>
      </div>
    </form>
  );
}
