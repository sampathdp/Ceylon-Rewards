"use client";

import { useState, type ComponentProps, type ReactNode } from "react";
import { Eye, EyeOff } from "lucide-react";

type Props = Omit<ComponentProps<"input">, "id" | "name"> & {
  name: string;
  label: string;
  error?: string;
  hint?: ReactNode;
  icon?: ReactNode;
  prefixBadge?: ReactNode;
  allowPasswordToggle?: boolean;
  /** Extra classes for the input itself (`className` styles the whole field, label and hint included). */
  inputClassName?: string;
};

/**
 * Modern luxury form input field with optional leading icon,
 * phone prefix badge (+94), password visibility toggle,
 * and gold-accented focus states.
 */
export function AuthField({
  name,
  label,
  error,
  hint,
  icon,
  prefixBadge,
  allowPasswordToggle = false,
  inputClassName = "",
  required,
  className = "",
  type = "text",
  ...rest
}: Props) {
  const [showPassword, setShowPassword] = useState(false);
  const id = `auth-f-${name}`;
  const described = [error ? `${id}-err` : null, hint ? `${id}-hint` : null]
    .filter(Boolean)
    .join(" ");

  const isPassword = type === "password";
  const effectiveType = isPassword ? (showPassword ? "text" : "password") : type;

  return (
    <div className={`group/field relative ${className}`}>
      <div className="mb-2 flex items-center justify-between">
        <label
          htmlFor={id}
          className="block text-[11px] font-semibold uppercase tracking-[0.22em] text-neutral-300 transition-colors group-focus-within/field:text-gold-light"
        >
          {label}
          {required && (
            <span aria-hidden className="ml-1 text-gold">
              *
            </span>
          )}
        </label>
      </div>

      <div className="relative flex items-center">
        {/* Leading Icon */}
        {icon && (
          <span
            aria-hidden="true"
            className="pointer-events-none absolute left-4.5 z-10 flex size-5 items-center justify-center text-muted transition-colors group-focus-within/field:text-gold-light"
          >
            {icon}
          </span>
        )}

        {/* Optional Prefix Badge (e.g. +94 Sri Lanka) */}
        {prefixBadge && (
          <div className="absolute left-3.5 z-10 flex items-center gap-1.5 rounded-lg border border-gold/30 bg-gold/10 px-2.5 py-1 text-xs font-semibold text-gold-light">
            {prefixBadge}
          </div>
        )}

        <input
          id={id}
          name={name}
          type={effectiveType}
          required={required}
          aria-invalid={error ? true : undefined}
          aria-describedby={described || undefined}
          className={`w-full rounded-2xl border bg-[#0d0d0d]/90 py-3.5 text-base text-foreground placeholder:text-neutral-500/70 transition-all duration-300 outline-none
            hover:border-gold/35 focus:border-gold focus:bg-black focus:ring-1 focus:ring-gold/40 focus:shadow-[0_0_20px_-3px_rgba(212,175,55,0.25)]
            ${icon ? "pl-12" : prefixBadge ? "pl-32" : "pl-5"}
            ${isPassword && allowPasswordToggle ? "pr-12" : "pr-5"}
            ${error ? "border-red-400/80 bg-red-950/10 text-red-100" : "border-gold/20"}
            ${inputClassName}`}
          {...rest}
        />

        {/* Trailing Password Visibility Toggle */}
        {isPassword && allowPasswordToggle && (
          <button
            type="button"
            tabIndex={-1}
            onClick={() => setShowPassword((prev) => !prev)}
            aria-label={showPassword ? "Hide password" : "Show password"}
            className="absolute right-3.5 z-10 flex size-8 items-center justify-center rounded-lg text-neutral-400 transition-colors hover:text-gold-light focus:outline-none"
          >
            {showPassword ? (
              <EyeOff className="size-4" strokeWidth={1.8} />
            ) : (
              <Eye className="size-4" strokeWidth={1.8} />
            )}
          </button>
        )}
      </div>

      {hint && !error && (
        <p id={`${id}-hint`} className="mt-1.5 text-xs text-neutral-400/80">
          {hint}
        </p>
      )}
      {error && (
        <p
          id={`${id}-err`}
          className="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-300"
        >
          <span className="inline-block size-1 rounded-full bg-red-400" />
          {error}
        </p>
      )}
    </div>
  );
}
