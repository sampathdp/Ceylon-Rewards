"use client";

import { ChevronDown } from "lucide-react";
import type { ReactNode } from "react";
import { AuthField } from "@/components/account/AuthField";
import { COUNTRIES, countryByIso } from "@/lib/phone";

type Props = {
  label: string;
  hint?: ReactNode;
  error?: string;
  country: string;
  onCountryChange: (iso: string) => void;
  value?: string;
  onChange?: (value: string) => void;
  required?: boolean;
  disabled?: boolean;
};

/**
 * Mobile number with a country-code picker. The visible badge shows the code; a transparent
 * native select sits on top of it, so the list is the device's own (searchable, accessible)
 * and shows full country names. Submit `toE164(country, value)`.
 */
export function PhoneField({
  label,
  hint,
  error,
  country,
  onCountryChange,
  value,
  onChange,
  required,
  disabled,
}: Props) {
  const current = countryByIso(country);

  return (
    <AuthField
      name="phone"
      label={label}
      type="tel"
      autoComplete="tel-national"
      inputMode="tel"
      placeholder={country === "LK" ? "077 123 4567" : "Mobile number"}
      hint={hint}
      error={error}
      required={required}
      disabled={disabled}
      value={value}
      onChange={onChange ? (e) => onChange(e.target.value) : undefined}
      prefixBadge={
        <span className="relative flex items-center gap-1">
          <span aria-hidden>
            {current.iso} +{current.dial}
          </span>
          <ChevronDown aria-hidden className="size-3" />
          <select
            aria-label="Country code"
            name="phone_country"
            disabled={disabled}
            value={country}
            onChange={(e) => onCountryChange(e.target.value)}
            className="absolute -inset-x-2.5 -inset-y-1 cursor-pointer opacity-0"
          >
            {COUNTRIES.map((c) => (
              <option key={c.iso} value={c.iso} className="bg-[#0d0d0d] text-white">
                {c.name} (+{c.dial})
              </option>
            ))}
          </select>
        </span>
      }
    />
  );
}
