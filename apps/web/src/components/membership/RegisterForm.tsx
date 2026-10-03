"use client";

import { useState } from "react";
import { CheckCircle2 } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { SelfieVerification } from "@/components/membership/SelfieVerification";

const input =
  "w-full rounded-2xl border bg-surface px-5 py-4 text-base outline-none transition-colors placeholder:text-muted/60 hover:border-line-strong focus:border-gold";
const labelCls = "mb-2 block text-[11px] font-semibold uppercase tracking-[0.22em] text-muted";

type Errors = Record<string, string>;

function Field({
  name,
  label,
  error,
  half,
  children,
}: {
  name: string;
  label: string;
  error?: string;
  half?: boolean;
  children: (p: {
    id: string;
    className: string;
    "aria-invalid": boolean;
    "aria-describedby"?: string;
  }) => React.ReactNode;
}) {
  const id = `r-${name}`;
  return (
    <div className={half ? "" : "sm:col-span-2"}>
      <label htmlFor={id} className={labelCls}>
        {label}{" "}
        <span aria-hidden className="text-gold">
          *
        </span>
      </label>
      {children({
        id,
        className: `${input} ${error ? "border-red-400/70" : "border-line"}`,
        "aria-invalid": !!error,
        "aria-describedby": error ? `${id}-err` : undefined,
      })}
      {error && (
        <p id={`${id}-err`} className="mt-2 text-sm text-red-300">
          {error}
        </p>
      )}
    </div>
  );
}

function Section({
  step,
  title,
  children,
}: {
  step: string;
  title: string;
  children: React.ReactNode;
}) {
  return (
    <fieldset className="rounded-3xl border border-line bg-surface/60 p-6 sm:p-10">
      <legend className="sr-only">{title}</legend>
      <div className="mb-8 flex items-center gap-4">
        <span className="flex size-10 items-center justify-center rounded-full border border-gold/50 font-serif text-lg text-gold-light">
          {step}
        </span>
        <h2 className="font-serif text-2xl font-medium sm:text-3xl">{title}</h2>
      </div>
      {children}
    </fieldset>
  );
}

const provinces = [
  "Central",
  "Eastern",
  "North Central",
  "Northern",
  "North Western",
  "Sabaragamuwa",
  "Southern",
  "Uva",
  "Western",
];

function ProvinceSelect(p: { id: string; className: string; name: string }) {
  return (
    <select {...p} defaultValue="" autoComplete="address-level1">
      <option value="" disabled>
        Select province
      </option>
      {provinces.map((v) => (
        <option key={v} value={v}>
          {v}
        </option>
      ))}
    </select>
  );
}

const phoneOk = (v: string) => /^(?:\+94|0)?7\d{8}$/.test(v.replace(/[\s-]/g, ""));
const zipOk = (v: string) => /^\d{5}$/.test(v.trim());

/** Front-end only: validates and shows success. Wire the submit to an API later. */
export function RegisterForm() {
  const [errors, setErrors] = useState<Errors>({});
  const [selfie, setSelfie] = useState<string | null>(null);
  const [sameAddress, setSameAddress] = useState(true);
  const [agree, setAgree] = useState(false);
  const [status, setStatus] = useState<"idle" | "sending" | "done">("idle");

  async function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const data = new FormData(e.currentTarget);
    const get = (k: string) => String(data.get(k) ?? "").trim();
    const next: Errors = {};

    for (const k of ["firstName", "lastName", "address", "city", "province"]) {
      if (!get(k)) next[k] = "This field is required.";
    }
    if (!zipOk(get("zip"))) next.zip = "Enter a 5-digit postal code.";
    if (!phoneOk(get("whatsapp")))
      next.whatsapp = "Enter a valid Sri Lankan mobile, e.g. 077 123 4567.";
    if (!sameAddress) {
      if (!get("dAddress")) next.dAddress = "This field is required.";
      if (!get("dCity")) next.dCity = "This field is required.";
      if (!get("dProvince")) next.dProvince = "This field is required.";
      if (!zipOk(get("dZip"))) next.dZip = "Enter a 5-digit postal code.";
    }
    if (!selfie) next.selfie = "A live selfie is required.";
    if (!agree) next.agree = "Please accept the terms to continue.";

    setErrors(next);
    if (Object.keys(next).length) {
      document.getElementById(`r-${Object.keys(next)[0]}`)?.focus();
      return;
    }
    setStatus("sending");
    await new Promise((r) => setTimeout(r, 900));
    setStatus("done");
  }

  if (status === "done") {
    return (
      <div
        role="status"
        className="rounded-3xl border border-gold/40 bg-gold/5 p-10 text-center sm:p-16"
      >
        <CheckCircle2 aria-hidden className="mx-auto size-14 text-gold" strokeWidth={1.25} />
        <h2 className="mt-6 font-serif text-4xl font-medium">Registration received.</h2>
        <p className="mx-auto mt-3 max-w-md text-muted">
          We&apos;ll verify your details and message you on WhatsApp once your card is on its way.
        </p>
      </div>
    );
  }

  return (
    <form onSubmit={onSubmit} noValidate className="space-y-8">
      <Section step="1" title="Personal details">
        <div className="grid gap-5 sm:grid-cols-2">
          <Field name="firstName" label="First name" half error={errors.firstName}>
            {(p) => <input {...p} name="firstName" autoComplete="given-name" />}
          </Field>
          <Field name="lastName" label="Last name" half error={errors.lastName}>
            {(p) => <input {...p} name="lastName" autoComplete="family-name" />}
          </Field>
          <Field name="whatsapp" label="WhatsApp number (contact)" error={errors.whatsapp}>
            {(p) => (
              <input
                {...p}
                name="whatsapp"
                type="tel"
                inputMode="tel"
                autoComplete="tel"
                placeholder="+94 77 123 4567"
              />
            )}
          </Field>
        </div>
      </Section>

      <Section step="2" title="Residential address">
        <div className="grid gap-5 sm:grid-cols-2">
          <Field name="address" label="Address" error={errors.address}>
            {(p) => (
              <input
                {...p}
                name="address"
                autoComplete="street-address"
                placeholder="House no., street, area"
              />
            )}
          </Field>
          <Field name="city" label="City" half error={errors.city}>
            {(p) => <input {...p} name="city" autoComplete="address-level2" />}
          </Field>
          <Field name="province" label="Province" half error={errors.province}>
            {(p) => <ProvinceSelect {...p} name="province" />}
          </Field>
          <Field name="zip" label="Zip / postal code" half error={errors.zip}>
            {(p) => (
              <input
                {...p}
                name="zip"
                inputMode="numeric"
                maxLength={5}
                autoComplete="postal-code"
                placeholder="00100"
              />
            )}
          </Field>
        </div>
      </Section>

      <Section step="3" title="Card delivery location">
        <label className="flex cursor-pointer items-center gap-3 text-foreground/85">
          <input
            type="checkbox"
            checked={sameAddress}
            onChange={(e) => setSameAddress(e.target.checked)}
            className="size-5 accent-[#d4af37]"
          />
          Deliver my card to my residential address
        </label>

        {!sameAddress && (
          <div className="mt-6 grid gap-5 sm:grid-cols-2">
            <Field name="dAddress" label="Delivery address" error={errors.dAddress}>
              {(p) => <input {...p} name="dAddress" placeholder="House no., street, area" />}
            </Field>
            <Field name="dCity" label="City" half error={errors.dCity}>
              {(p) => <input {...p} name="dCity" />}
            </Field>
            <Field name="dProvince" label="Province" half error={errors.dProvince}>
              {(p) => <ProvinceSelect {...p} name="dProvince" />}
            </Field>
            <Field name="dZip" label="Zip / postal code" half error={errors.dZip}>
              {(p) => (
                <input {...p} name="dZip" inputMode="numeric" maxLength={5} placeholder="00100" />
              )}
            </Field>
          </div>
        )}
      </Section>

      <Section step="4" title="Live selfie verification">
        <SelfieVerification value={selfie} onChange={setSelfie} error={errors.selfie} />
      </Section>

      <div>
        <label className="flex cursor-pointer items-start gap-3 text-sm text-foreground/80">
          <input
            type="checkbox"
            checked={agree}
            onChange={(e) => setAgree(e.target.checked)}
            className="mt-0.5 size-5 shrink-0 accent-[#d4af37]"
          />
          <span>
            I agree to the{" "}
            <a href="/terms" className="text-gold-light underline">
              Terms
            </a>{" "}
            and{" "}
            <a href="/privacy" className="text-gold-light underline">
              Privacy Policy
            </a>
            , and consent to my selfie being used for identity verification.
          </span>
        </label>
        {errors.agree && <p className="mt-2 text-sm text-red-300">{errors.agree}</p>}
      </div>

      <Button type="submit" size="lg" arrow disabled={status === "sending"}>
        {status === "sending" ? "Submitting…" : "Create my card"}
      </Button>
    </form>
  );
}
