"use client";

import Link from "next/link";
import { useState, useId } from "react";
import { MailCheck, User, Mail, Lock, Sparkles, CheckCircle2, ShieldAlert } from "lucide-react";
import { motion } from "motion/react";
import { Button } from "@/components/ui/Button";
import { FormMessage } from "@/components/ui/Field";
import { AuthField } from "./AuthField";
import { PhoneVerification } from "./PhoneVerification";
import { DEFAULT_COUNTRY, toE164 } from "@/lib/phone";
import { ApiError } from "@/lib/api/errors";
import { register } from "@/lib/auth/customer-client";
import { firstFieldError } from "@/lib/account/format";

type Props = {
  onNameChange?: (name: string) => void;
};

/**
 * Calculates password strength on a 0-4 scale:
 * - Length >= 8
 * - Has both uppercase & lowercase
 * - Has digit
 * - Has special character
 */
function getPasswordStrength(pwd: string): { score: number; label: string } {
  if (!pwd) return { score: 0, label: "Enter password" };
  let s = 0;
  if (pwd.length >= 8) s++;
  if (/[a-z]/.test(pwd) && /[A-Z]/.test(pwd)) s++;
  if (/\d/.test(pwd)) s++;
  if (/[^A-Za-z0-9]/.test(pwd)) s++;

  const labels = ["Weak", "Fair", "Good", "Strong", "Exceptional"];
  return { score: s, label: labels[s] };
}

export function SignUpForm({ onNameChange }: Props) {
  const termsId = useId();
  const marketingId = useId();

  const [firstName, setFirstName] = useState("");
  const [lastName, setLastName] = useState("");
  const [password, setPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [country, setCountry] = useState(DEFAULT_COUNTRY);

  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [failure, setFailure] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [sentTo, setSentTo] = useState<string | null>(null);
  const [phoneNumber, setPhoneNumber] = useState("");
  // Proof from the SMS check; registration is refused without it.
  const [phoneProof, setPhoneProof] = useState<{ phone: string; token: string } | null>(null);

  const handleFirstNameChange = (val: string) => {
    setFirstName(val);
    const full = `${val} ${lastName}`.trim();
    onNameChange?.(full);
  };

  const handleLastNameChange = (val: string) => {
    setLastName(val);
    const full = `${firstName} ${val}`.trim();
    onNameChange?.(full);
  };

  const strength = getPasswordStrength(password);
  const passwordsMatch =
    password.length > 0 && confirmPassword.length > 0 && password === confirmPassword;

  async function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    const get = (k: string) => String(f.get(k) ?? "").trim();

    const next: Record<string, string[]> = {};
    if (get("password") !== String(f.get("password_confirmation") ?? "")) {
      next.password_confirmation = ["The passwords do not match."];
    }
    if (String(f.get("password") ?? "").length < 8) {
      next.password = ["Use at least 8 characters."];
    }
    const phone = toE164(country, phoneNumber);
    if (!phone) {
      next.phone = [
        country === "LK"
          ? "Enter a valid mobile number, for example 077 123 4567."
          : "Enter a valid mobile number for the selected country.",
      ];
    } else if (phoneProof?.phone !== phone) {
      next.phone = ["Verify your mobile number with the SMS code first."];
    }
    if (!f.get("terms_accepted")) {
      next.terms_accepted = ["Please accept the terms of membership to continue."];
    }

    setErrors(next);
    setFailure(null);
    if (Object.keys(next).length > 0) return;

    setBusy(true);
    try {
      await register({
        first_name: get("first_name"),
        last_name: get("last_name"),
        email: get("email"),
        phone: phone as string,
        phone_verification_token: phoneProof?.token ?? "",
        password: String(f.get("password") ?? ""),
        password_confirmation: String(f.get("password_confirmation") ?? ""),
        terms_accepted: true,
        marketing_opt_in: Boolean(f.get("marketing_opt_in")),
      });
      setSentTo(get("email"));
    } catch (error) {
      if (error instanceof ApiError && error.status === 422) {
        setErrors(error.errors);
        setFailure("Please review the highlighted details below.");
      } else if (error instanceof ApiError && error.status === 429) {
        setFailure("Too many requests. Please wait a few minutes and try again.");
      } else {
        setFailure("We could not complete your registration. Please try again.");
      }
    } finally {
      setBusy(false);
    }
  }

  if (sentTo) {
    return (
      <motion.div
        initial={{ opacity: 0, scale: 0.96 }}
        animate={{ opacity: 1, scale: 1 }}
        role="status"
        className="relative isolate overflow-hidden rounded-[28px] border border-gold/40 bg-gradient-to-b from-[#14120e] via-[#0c0a08] to-[#070707] p-8 sm:p-12 text-center shadow-[0_30px_90px_-20px_rgba(0,0,0,0.98),0_0_60px_-15px_rgba(212,175,55,0.3)]"
      >
        <div
          aria-hidden
          className="pointer-events-none absolute left-1/2 top-0 -z-10 size-64 -translate-x-1/2 rounded-full bg-gold/15 blur-3xl"
        />

        <div className="mx-auto flex size-16 items-center justify-center rounded-2xl border border-gold/40 bg-gold/10 text-gold-light shadow-[0_0_25px_rgba(212,175,55,0.4)]">
          <MailCheck className="size-8" strokeWidth={1.5} />
        </div>

        <div className="mt-6 flex items-center justify-center gap-1.5 text-xs font-semibold uppercase tracking-[0.25em] text-gold-light">
          <Sparkles className="size-3 text-gold" />
          <span>Application Received</span>
        </div>

        <h2 className="mt-2 font-serif text-3xl sm:text-4xl font-medium tracking-tight text-white">
          Check Your Inbox.
        </h2>

        <p className="mx-auto mt-4 max-w-md text-sm sm:text-base leading-relaxed text-neutral-300">
          We have dispatched a confidential verification link to{" "}
          <strong className="text-gold-light font-medium">{sentTo}</strong>. Confirm your email to
          activate your digital card pass and begin enjoying island privileges.
        </p>

        <div className="mt-8 flex flex-col sm:flex-row items-center justify-center gap-4">
          <Button
            href="/login"
            size="lg"
            arrow
            className="w-full sm:w-auto shadow-[0_8px_30px_-8px_rgba(212,175,55,0.6)]"
          >
            Proceed to Member Sign In
          </Button>
        </div>

        <p className="mt-6 text-xs text-neutral-500">
          Did not receive the dispatch? Check your spam folder or contact
          concierge@ceylonrewards.com
        </p>
      </motion.div>
    );
  }

  return (
    <div className="relative isolate overflow-hidden rounded-[28px] border border-white/10 bg-[#08080a]/95 p-6 sm:p-9 shadow-[0_30px_90px_-20px_rgba(0,0,0,0.99)] backdrop-blur-2xl">
      <div className="mb-7">
        <div className="flex items-center gap-2">
          <span className="flex size-7 items-center justify-center rounded-full border border-gold/30 bg-gold/5 text-gold-light">
            <Sparkles className="size-3.5" />
          </span>
          <span className="text-[10px] font-semibold uppercase tracking-[0.25em] text-gold-light">
            Membership Application
          </span>
        </div>
        <h2 className="mt-2 font-serif text-2xl sm:text-3xl font-medium tracking-tight text-white">
          Create Your Member Pass
        </h2>
        <p className="mt-1.5 text-xs sm:text-sm text-neutral-400">
          Complimentary activation. Your name will be embossed onto your digital black card.
        </p>
      </div>

      <form onSubmit={onSubmit} noValidate className="grid gap-5">
        {/* Step 1: Member Identity */}
        <div className="grid gap-4 sm:grid-cols-2">
          <AuthField
            name="first_name"
            label="First Name"
            autoComplete="given-name"
            placeholder="Amara"
            icon={<User className="size-4.5" />}
            required
            value={firstName}
            onChange={(e) => handleFirstNameChange(e.target.value)}
            error={firstFieldError(errors, "first_name")}
          />

          <AuthField
            name="last_name"
            label="Last Name"
            autoComplete="family-name"
            placeholder="Perera"
            icon={<User className="size-4.5" />}
            required
            value={lastName}
            onChange={(e) => handleLastNameChange(e.target.value)}
            error={firstFieldError(errors, "last_name")}
          />
        </div>

        {/* Step 2: Contact Information */}
        <AuthField
          name="email"
          label="Email Address"
          type="email"
          autoComplete="email"
          placeholder="amara@example.com"
          icon={<Mail className="size-4.5" />}
          hint="We will email an instant confirmation link."
          required
          error={firstFieldError(errors, "email")}
        />

        <PhoneVerification
          country={country}
          onCountryChange={setCountry}
          value={phoneNumber}
          onChange={setPhoneNumber}
          verified={phoneProof !== null}
          onVerified={setPhoneProof}
          error={firstFieldError(errors, "phone")}
        />

        {/* Step 3: Vault Security */}
        <div className="grid gap-4 sm:grid-cols-2">
          <div className="space-y-1.5">
            <AuthField
              name="password"
              label="Master Password"
              type="password"
              autoComplete="new-password"
              placeholder="••••••••••••"
              icon={<Lock className="size-4.5" />}
              allowPasswordToggle
              required
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              error={firstFieldError(errors, "password")}
            />

            {/* Password strength indicator */}
            {password.length > 0 && (
              <div className="pt-1">
                <div className="flex items-center justify-between text-[10px] text-neutral-400">
                  <span>Vault Strength:</span>
                  <span
                    className={`font-semibold ${
                      strength.score <= 1
                        ? "text-red-300"
                        : strength.score === 2
                          ? "text-amber-300"
                          : "text-gold-light"
                    }`}
                  >
                    {strength.label}
                  </span>
                </div>
                <div className="mt-1 flex gap-1">
                  {[1, 2, 3, 4].map((step) => (
                    <div
                      key={step}
                      className={`h-1 flex-1 rounded-full transition-colors duration-300 ${
                        step <= strength.score
                          ? strength.score <= 1
                            ? "bg-red-400"
                            : strength.score === 2
                              ? "bg-amber-400"
                              : "bg-gold"
                          : "bg-neutral-800"
                      }`}
                    />
                  ))}
                </div>
              </div>
            )}
          </div>

          <div className="space-y-1.5">
            <AuthField
              name="password_confirmation"
              label="Confirm Password"
              type="password"
              autoComplete="new-password"
              placeholder="••••••••••••"
              icon={<Lock className="size-4.5" />}
              allowPasswordToggle
              required
              value={confirmPassword}
              onChange={(e) => setConfirmPassword(e.target.value)}
              error={firstFieldError(errors, "password_confirmation")}
            />

            {passwordsMatch && (
              <p className="flex items-center gap-1 text-[11px] font-medium text-emerald-400 pt-1">
                <CheckCircle2 className="size-3" />
                <span>Passwords match</span>
              </p>
            )}
          </div>
        </div>

        {/* Step 4: Terms & Consents */}
        <div className="space-y-3 rounded-2xl border border-gold/15 bg-black/40 p-4">
          <label
            htmlFor={termsId}
            className="flex items-start gap-3 cursor-pointer text-xs text-neutral-300"
          >
            <input
              id={termsId}
              type="checkbox"
              name="terms_accepted"
              className="mt-0.5 size-4 rounded accent-[#d4af37] cursor-pointer"
              aria-invalid={errors.terms_accepted ? true : undefined}
            />
            <span className="leading-relaxed">
              I agree to the{" "}
              <Link
                href="/terms"
                className="text-gold-light underline underline-offset-4 hover:text-white"
              >
                Terms of Membership
              </Link>{" "}
              and acknowledge the{" "}
              <Link
                href="/privacy"
                className="text-gold-light underline underline-offset-4 hover:text-white"
              >
                Privacy Policy
              </Link>
              .
            </span>
          </label>

          {errors.terms_accepted && (
            <p className="flex items-center gap-1 text-xs text-red-300">
              <ShieldAlert className="size-3.5 shrink-0" />
              <span>{firstFieldError(errors, "terms_accepted")}</span>
            </p>
          )}

          <label
            htmlFor={marketingId}
            className="flex items-start gap-3 cursor-pointer text-xs text-neutral-400"
          >
            <input
              id={marketingId}
              type="checkbox"
              name="marketing_opt_in"
              className="mt-0.5 size-4 rounded accent-[#d4af37] cursor-pointer"
            />
            <span className="leading-relaxed">
              Receive confidential member previews for new partner villa openings and seasonal
              privileges.
            </span>
          </label>
        </div>

        {failure && <FormMessage tone="error">{failure}</FormMessage>}

        <Button
          type="submit"
          size="lg"
          arrow
          disabled={busy || phoneProof === null}
          className="w-full shadow-[0_8px_30px_-8px_rgba(212,175,55,0.5)]"
        >
          {busy ? "Forging Your Membership Pass…" : "Issue Membership Pass"}
        </Button>

        {/* Footer Link */}
        <div className="border-t border-gold/15 pt-4 text-center">
          <p className="text-xs text-neutral-400">
            Already hold an active card pass?{" "}
            <Link
              href="/login"
              className="font-medium text-gold-light underline underline-offset-4 hover:text-white transition-colors"
            >
              Sign in to your account
            </Link>
          </p>
        </div>
      </form>
    </div>
  );
}
