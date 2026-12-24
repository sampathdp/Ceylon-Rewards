"use client";

import Link from "next/link";
import { useId, useRef, useState, type KeyboardEvent } from "react";
import {
  ArrowLeft,
  Check,
  CheckCircle2,
  IdCard,
  Lock,
  Mail,
  MailCheck,
  ScanFace,
  ShieldAlert,
  Smartphone,
  Sparkles,
  User,
  type LucideIcon,
} from "lucide-react";
import { AnimatePresence, motion } from "motion/react";
import { Button } from "@/components/ui/Button";
import { FormMessage } from "@/components/ui/Field";
import { AuthField } from "./AuthField";
import { PhoneVerification } from "./PhoneVerification";
import { SelfieVerification } from "@/components/membership/SelfieVerification";
import { dataUrlToBlob } from "@/lib/data-url";
import { DEFAULT_COUNTRY, toE164 } from "@/lib/phone";
import { ApiError } from "@/lib/api/errors";
import { register } from "@/lib/auth/customer-client";
import { getAllDistricts, type ApiDistrict } from "@/lib/api/public";
import { useApi } from "@/lib/api/use-api";
import { firstFieldError } from "@/lib/account/format";
import {
  isValidNic,
  isValidPassport,
  normalizeDocument,
  type Nationality,
} from "@/lib/identity-document";

type Props = {
  onNameChange?: (name: string) => void;
  organization?: string;
  /** Secret from a single-use invite link; registers into the invite's organization. */
  invite?: string;
  /** The email a personal invite was made for: filled in and fixed. */
  invitedEmail?: string;
};

type Errors = Record<string, string[]>;

type Step = {
  id: "details" | "mobile" | "face" | "security";
  label: string;
  title: string;
  hint: string;
  icon: LucideIcon;
  /** API field names that belong on this step, to send the member back to the right tab. */
  fields: string[];
};

const STEPS: readonly Step[] = [
  {
    id: "details",
    label: "Details",
    title: "Tell us who you are",
    hint: "Your name is embossed onto your digital card.",
    icon: User,
    fields: [
      "first_name",
      "last_name",
      "nationality",
      "national_id",
      "passport_number",
      "date_of_birth",
      "address_line",
      "district",
      "email",
    ],
  },
  {
    id: "mobile",
    label: "Mobile",
    title: "Verify your mobile number",
    hint: "We text a 6-digit code to confirm the number is yours.",
    icon: Smartphone,
    fields: ["phone", "phone_verification_token"],
  },
  {
    id: "face",
    label: "Face ID",
    title: "Take a live selfie",
    hint: "Confirms the card belongs to you. Taken live, used only to verify your card, never as your profile picture.",
    icon: ScanFace,
    fields: ["photo"],
  },
  {
    id: "security",
    label: "Secure",
    title: "Secure your account",
    hint: "Choose a password and review the terms.",
    icon: Lock,
    fields: ["password", "password_confirmation", "terms_accepted"],
  },
];

const EMAIL_OK = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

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

const phoneProblem = (country: string) =>
  country === "LK"
    ? "Enter a valid mobile number, for example 077 123 4567."
    : "Enter a valid mobile number for the selected country.";

/** Latest date of birth the API accepts (members must be at least 13). */
function maxBirthDate(): string {
  const d = new Date();
  d.setFullYear(d.getFullYear() - 13);
  d.setDate(d.getDate() - 1);
  return d.toISOString().slice(0, 10);
}

export function SignUpForm({ onNameChange, organization, invite, invitedEmail }: Props) {
  const termsId = useId();
  const marketingId = useId();
  const tabsId = useId();
  const tabRefs = useRef<(HTMLButtonElement | null)[]>([]);

  const [step, setStep] = useState(0);

  const [firstName, setFirstName] = useState("");
  const [lastName, setLastName] = useState("");
  const [nationality, setNationality] = useState<Nationality>("sri_lankan");
  const [nic, setNic] = useState("");
  const [passport, setPassport] = useState("");
  const [birthDate, setBirthDate] = useState("");
  const [address, setAddress] = useState("");
  const [district, setDistrict] = useState("");
  const districts = useApi<ApiDistrict[]>(getAllDistricts, "/public/districts?all=1");
  const [email, setEmail] = useState(invitedEmail ?? "");
  const [country, setCountry] = useState(DEFAULT_COUNTRY);
  const [phoneNumber, setPhoneNumber] = useState("");
  // Proof from the SMS check; registration is refused without it.
  const [phoneProof, setPhoneProof] = useState<{ phone: string; token: string } | null>(null);
  // The live selfie (a JPEG data URL), taken on this device or handed off from a phone by QR.
  const [selfie, setSelfie] = useState<string | null>(null);
  const [password, setPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [terms, setTerms] = useState(false);
  const [marketing, setMarketing] = useState(false);

  const [errors, setErrors] = useState<Errors>({});
  const [failure, setFailure] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [sentTo, setSentTo] = useState<string | null>(null);

  const e164 = toE164(country, phoneNumber);
  const strength = getPasswordStrength(password);
  const passwordsMatch =
    password.length > 0 && confirmPassword.length > 0 && password === confirmPassword;

  /** What is wrong on a step; an empty object means the member may move on. */
  function problems(id: Step["id"]): Errors {
    const out: Errors = {};
    if (id === "details") {
      if (!firstName.trim()) out.first_name = ["Enter your first name."];
      if (!lastName.trim()) out.last_name = ["Enter your last name."];
      if (nationality === "sri_lankan") {
        if (!isValidNic(nic)) {
          out.national_id = ["Enter a valid NIC: 9 digits and V/X (e.g. 901234567V) or 12 digits."];
        }
      } else if (!isValidPassport(passport)) {
        out.passport_number = ["Enter a valid passport number: 6-9 letters and digits."];
      }
      if (!birthDate) out.date_of_birth = ["Enter your date of birth."];
      else if (birthDate <= "1900-01-01" || birthDate > maxBirthDate()) {
        out.date_of_birth = ["Enter a valid date of birth. Members must be at least 13."];
      }
      if (!address.trim()) out.address_line = ["Enter your address."];
      if (!district) out.district = ["Select your district."];
      if (!EMAIL_OK.test(email.trim())) out.email = ["Enter a valid email address."];
    } else if (id === "mobile") {
      if (!e164) out.phone = [phoneProblem(country)];
      else if (phoneProof?.phone !== e164) {
        out.phone = ["Verify your mobile number with the SMS code first."];
      }
    } else if (id === "face") {
      if (!selfie) out.photo = ["Take your live selfie to continue."];
    } else {
      if (password.length < 8) out.password = ["Use at least 8 characters."];
      if (password !== confirmPassword) {
        out.password_confirmation = ["The passwords do not match."];
      }
      if (!terms) out.terms_accepted = ["Please accept the terms of membership to continue."];
    }
    return out;
  }

  const done = STEPS.map((s) => Object.keys(problems(s.id)).length === 0);
  // The furthest tab the member may open: everything before it is complete.
  const reach = done.findIndex((d) => !d) === -1 ? STEPS.length - 1 : done.findIndex((d) => !d);
  const last = step === STEPS.length - 1;

  function go(to: number) {
    setFailure(null);
    setStep(to);
    requestAnimationFrame(() => tabRefs.current[to]?.focus({ preventScroll: true }));
  }

  function next() {
    const found = problems(STEPS[step].id);
    setErrors((prev) => ({ ...prev, ...found }));
    if (Object.keys(found).length === 0) go(step + 1);
  }

  function onTabKey(e: KeyboardEvent<HTMLButtonElement>, index: number) {
    const delta = e.key === "ArrowRight" ? 1 : e.key === "ArrowLeft" ? -1 : 0;
    if (!delta) return;
    e.preventDefault();
    const target = Math.min(Math.max(index + delta, 0), reach);
    go(target);
  }

  async function submit() {
    // Re-check every step, and open the first one with a problem.
    const all: Errors = {};
    let firstBad = -1;
    STEPS.forEach((s, i) => {
      const found = problems(s.id);
      if (Object.keys(found).length > 0 && firstBad === -1) firstBad = i;
      Object.assign(all, found);
    });
    setErrors(all);
    setFailure(null);
    if (firstBad !== -1) {
      go(firstBad);
      return;
    }

    setBusy(true);
    try {
      await register(
        {
          first_name: firstName.trim(),
          last_name: lastName.trim(),
          nationality,
          ...(nationality === "sri_lankan"
            ? { national_id: normalizeDocument(nic) }
            : { passport_number: normalizeDocument(passport) }),
          date_of_birth: birthDate,
          address_line: address.trim(),
          district,
          email: email.trim(),
          phone: e164 as string,
          phone_verification_token: phoneProof?.token ?? "",
          password,
          password_confirmation: confirmPassword,
          terms_accepted: true,
          marketing_opt_in: marketing,
          ...(organization ? { organization } : {}),
          ...(invite ? { invite } : {}),
        },
        selfie ? dataUrlToBlob(selfie) : null,
      );
      setSentTo(email.trim());
    } catch (error) {
      if (error instanceof ApiError && error.status === 422) {
        setErrors(error.errors);
        const bad = STEPS.findIndex((s) => s.fields.some((f) => error.errors[f]));
        if (bad !== -1) setStep(bad);
        setFailure("Please review the highlighted details.");
      } else if (error instanceof ApiError && error.code === "invite_invalid") {
        setFailure(
          "This invite link has expired or has already been used. Please ask for a new one.",
        );
      } else if (error instanceof ApiError && error.status === 429) {
        setFailure("Too many requests. Please wait a few minutes and try again.");
      } else {
        setFailure("We could not complete your registration. Please try again.");
      }
    } finally {
      setBusy(false);
    }
  }

  function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (last) void submit();
    else next();
  }

  if (sentTo) {
    return (
      <motion.div
        initial={{ opacity: 0, scale: 0.96 }}
        animate={{ opacity: 1, scale: 1 }}
        role="status"
        className="relative isolate overflow-hidden rounded-[28px] border border-gold/40 bg-gradient-to-b from-[#14120e] via-[#0c0a08] to-[#070707] p-6 text-center shadow-[0_30px_90px_-20px_rgba(0,0,0,0.98),0_0_60px_-15px_rgba(212,175,55,0.3)] sm:p-12"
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

        <h2 className="mt-2 font-serif text-3xl font-medium tracking-tight text-white sm:text-4xl">
          Check Your Inbox.
        </h2>

        <p className="mx-auto mt-4 max-w-md text-sm leading-relaxed text-neutral-300 sm:text-base">
          We have dispatched a confidential verification link to{" "}
          <strong className="break-all font-medium text-gold-light">{sentTo}</strong>. Confirm your
          email to activate your digital card pass and begin enjoying island privileges.
        </p>

        <div className="mt-8 flex flex-col items-center justify-center gap-4 sm:flex-row">
          <Button
            href="/login"
            size="lg"
            arrow
            className="w-full shadow-[0_8px_30px_-8px_rgba(212,175,55,0.6)] sm:w-auto"
          >
            Proceed to Member Sign In
          </Button>
        </div>

        <p className="mx-auto mt-6 max-w-md text-xs leading-relaxed text-neutral-400">
          Once you sign in, you can add a profile photo from{" "}
          <span className="text-gold-light">Account → Profile</span>. Your verification selfie is
          kept separately and is never shown as your profile picture.
        </p>

        <p className="mt-4 text-xs text-neutral-500">
          Did not receive the dispatch? Check your spam folder or contact
          concierge@ceylonrewards.com
        </p>
      </motion.div>
    );
  }

  const current = STEPS[step];

  return (
    <div className="relative isolate overflow-hidden rounded-[24px] border border-white/10 bg-[#08080a]/95 shadow-[0_30px_90px_-20px_rgba(0,0,0,0.99)] backdrop-blur-2xl sm:rounded-[28px]">
      {/* Header */}
      <div className="border-b border-white/[0.07] px-5 pb-5 pt-6 sm:px-9 sm:pt-8">
        <div className="flex items-center justify-between gap-3">
          <span className="flex items-center gap-2 text-[10px] font-semibold uppercase tracking-[0.25em] text-gold-light">
            <span className="flex size-7 items-center justify-center rounded-full border border-gold/30 bg-gold/5">
              <Sparkles className="size-3.5" />
            </span>
            Membership Application
          </span>
          <span className="text-[11px] tabular-nums text-neutral-400">
            Step {step + 1} of {STEPS.length}
          </span>
        </div>
        <h2 className="mt-3 font-serif text-2xl font-medium tracking-tight text-white sm:text-3xl">
          Create Your Member Pass
        </h2>

        {/* Tabs */}
        <div
          role="tablist"
          aria-label="Registration steps"
          className="mt-5 grid grid-cols-4 gap-1 rounded-2xl border border-white/10 bg-black/50 p-1"
        >
          {STEPS.map((s, i) => {
            const active = i === step;
            const complete = done[i] && i < step;
            const locked = i > reach;
            const Icon = s.icon;
            return (
              <button
                key={s.id}
                ref={(el) => {
                  tabRefs.current[i] = el;
                }}
                type="button"
                role="tab"
                id={`${tabsId}-tab-${s.id}`}
                aria-selected={active}
                aria-controls={`${tabsId}-panel-${s.id}`}
                tabIndex={active ? 0 : -1}
                disabled={locked}
                onClick={() => go(i)}
                onKeyDown={(e) => onTabKey(e, i)}
                className={`flex min-w-0 flex-col items-center gap-1 rounded-xl px-1 py-2.5 text-[10px] font-semibold uppercase tracking-[0.12em] transition-colors sm:flex-row sm:justify-center sm:gap-2 sm:px-3 sm:text-[11px] sm:tracking-[0.18em] ${
                  active
                    ? "bg-gold-gradient text-[#14110c] shadow-[0_6px_20px_-8px_rgba(212,175,55,0.7)]"
                    : complete
                      ? "text-gold-light hover:bg-gold/10"
                      : locked
                        ? "cursor-not-allowed text-neutral-600"
                        : "text-neutral-300 hover:bg-white/5"
                }`}
              >
                {complete ? (
                  <Check aria-hidden className="size-4 shrink-0" strokeWidth={2.5} />
                ) : (
                  <Icon aria-hidden className="size-4 shrink-0" strokeWidth={1.75} />
                )}
                <span className="max-w-full truncate">{s.label}</span>
              </button>
            );
          })}
        </div>
      </div>

      <form onSubmit={onSubmit} noValidate>
        <div className="px-5 py-6 sm:px-9 sm:py-8">
          <div className="mb-6">
            <h3 className="font-serif text-xl font-medium text-white sm:text-2xl">
              {current.title}
            </h3>
            <p className="mt-1 text-xs leading-relaxed text-neutral-400 sm:text-sm">
              {current.hint}
            </p>
          </div>

          <AnimatePresence mode="wait" initial={false}>
            <motion.div
              key={current.id}
              role="tabpanel"
              id={`${tabsId}-panel-${current.id}`}
              aria-labelledby={`${tabsId}-tab-${current.id}`}
              initial={{ opacity: 0, y: 8 }}
              animate={{ opacity: 1, y: 0 }}
              exit={{ opacity: 0, y: -8 }}
              transition={{ duration: 0.18 }}
              className="grid gap-5"
            >
              {current.id === "details" && (
                <>
                  <div className="grid gap-4 sm:grid-cols-2">
                    <AuthField
                      name="first_name"
                      label="First Name"
                      autoComplete="given-name"
                      placeholder="Amara"
                      icon={<User className="size-4.5" />}
                      required
                      value={firstName}
                      onChange={(e) => {
                        setFirstName(e.target.value);
                        onNameChange?.(`${e.target.value} ${lastName}`.trim());
                      }}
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
                      onChange={(e) => {
                        setLastName(e.target.value);
                        onNameChange?.(`${firstName} ${e.target.value}`.trim());
                      }}
                      error={firstFieldError(errors, "last_name")}
                    />
                  </div>
                  <div className="space-y-1.5">
                    <label
                      htmlFor="nationality"
                      className="block text-[11px] font-semibold uppercase tracking-[0.22em] text-neutral-300"
                    >
                      Nationality
                      <span aria-hidden className="ml-1 text-gold">
                        *
                      </span>
                    </label>
                    <select
                      id="nationality"
                      name="nationality"
                      value={nationality}
                      onChange={(e) => {
                        setNationality(e.target.value as Nationality);
                        setErrors((prev) => ({ ...prev, national_id: [], passport_number: [] }));
                      }}
                      className="h-12 w-full rounded-xl border border-white/10 bg-black/50 px-4 text-sm text-white outline-none focus:border-gold/60"
                    >
                      <option value="sri_lankan">Sri Lankan</option>
                      <option value="foreign">Foreign national</option>
                    </select>
                  </div>
                  {nationality === "sri_lankan" ? (
                    <AuthField
                      key="nic"
                      name="national_id"
                      label="NIC Number"
                      placeholder="901234567V or 199012345678"
                      icon={<IdCard className="size-4.5" />}
                      autoComplete="off"
                      maxLength={14}
                      required
                      value={nic}
                      onChange={(e) => setNic(e.target.value.toUpperCase())}
                      error={firstFieldError(errors, "national_id")}
                    />
                  ) : (
                    <AuthField
                      key="passport"
                      name="passport_number"
                      label="Passport Number"
                      placeholder="N1234567"
                      icon={<IdCard className="size-4.5" />}
                      autoComplete="off"
                      maxLength={11}
                      required
                      value={passport}
                      onChange={(e) => setPassport(e.target.value.toUpperCase())}
                      error={firstFieldError(errors, "passport_number")}
                    />
                  )}
                  <AuthField
                    name="date_of_birth"
                    label="Date of Birth"
                    type="date"
                    autoComplete="bday"
                    min="1900-01-02"
                    max={maxBirthDate()}
                    inputClassName="[color-scheme:dark]"
                    required
                    value={birthDate}
                    onChange={(e) => setBirthDate(e.target.value)}
                    error={firstFieldError(errors, "date_of_birth")}
                  />
                  <AuthField
                    name="address_line"
                    label="Address"
                    autoComplete="street-address"
                    placeholder="No. 12, Galle Road, Colombo 03"
                    maxLength={255}
                    required
                    value={address}
                    onChange={(e) => setAddress(e.target.value)}
                    error={firstFieldError(errors, "address_line")}
                  />
                  <div className="space-y-1.5">
                    <label
                      htmlFor="district"
                      className="block text-[11px] font-semibold uppercase tracking-[0.22em] text-neutral-300"
                    >
                      District
                      <span aria-hidden className="ml-1 text-gold">
                        *
                      </span>
                    </label>
                    <select
                      id="district"
                      name="district"
                      required
                      value={district}
                      onChange={(e) => setDistrict(e.target.value)}
                      disabled={districts.loading}
                      aria-invalid={firstFieldError(errors, "district") ? true : undefined}
                      aria-describedby={
                        firstFieldError(errors, "district") ? "district-err" : undefined
                      }
                      className="h-12 w-full rounded-xl border border-white/10 bg-black/50 px-4 text-sm text-white outline-none focus:border-gold/60 aria-[invalid=true]:border-red-400/80"
                    >
                      <option value="">
                        {districts.loading ? "Loading districts…" : "Select your district"}
                      </option>
                      {(districts.data ?? []).map((d) => (
                        <option key={d.slug} value={d.slug}>
                          {d.name}
                        </option>
                      ))}
                    </select>
                    {firstFieldError(errors, "district") && (
                      <p id="district-err" className="text-xs font-medium text-red-300">
                        {firstFieldError(errors, "district")}
                      </p>
                    )}
                  </div>
                  <AuthField
                    name="email"
                    label="Email Address"
                    type="email"
                    autoComplete="email"
                    placeholder="amara@example.com"
                    icon={<Mail className="size-4.5" />}
                    hint={
                      invitedEmail
                        ? "Your invitation is for this email address."
                        : "We will email an instant confirmation link."
                    }
                    required
                    readOnly={Boolean(invitedEmail)}
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                    error={firstFieldError(errors, "email")}
                  />
                </>
              )}

              {current.id === "mobile" && (
                <PhoneVerification
                  country={country}
                  onCountryChange={setCountry}
                  value={phoneNumber}
                  onChange={setPhoneNumber}
                  verified={phoneProof !== null && phoneProof.phone === e164}
                  onVerified={setPhoneProof}
                  error={firstFieldError(errors, "phone")}
                />
              )}

              {current.id === "face" && (
                <SelfieVerification
                  value={selfie}
                  onChange={setSelfie}
                  error={firstFieldError(errors, "photo")}
                />
              )}

              {current.id === "security" && (
                <>
                  <div className="grid gap-5 sm:grid-cols-2">
                    <div className="space-y-1.5">
                      <AuthField
                        name="password"
                        label="Master Password"
                        type="password"
                        autoComplete="new-password"
                        placeholder="At least 8 characters"
                        icon={<Lock className="size-4.5" />}
                        allowPasswordToggle
                        required
                        value={password}
                        onChange={(e) => setPassword(e.target.value)}
                        error={firstFieldError(errors, "password")}
                      />
                      {password.length > 0 && (
                        <div className="pt-1">
                          <div className="flex items-center justify-between text-[10px] text-neutral-400">
                            <span>Strength</span>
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
                            {[1, 2, 3, 4].map((bar) => (
                              <div
                                key={bar}
                                className={`h-1 flex-1 rounded-full transition-colors duration-300 ${
                                  bar <= strength.score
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
                        placeholder="Repeat password"
                        icon={<Lock className="size-4.5" />}
                        allowPasswordToggle
                        required
                        value={confirmPassword}
                        onChange={(e) => setConfirmPassword(e.target.value)}
                        error={firstFieldError(errors, "password_confirmation")}
                      />
                      {passwordsMatch && (
                        <p className="flex items-center gap-1 pt-1 text-[11px] font-medium text-emerald-400">
                          <CheckCircle2 className="size-3" />
                          <span>Passwords match</span>
                        </p>
                      )}
                    </div>
                  </div>

                  <div className="space-y-3 rounded-2xl border border-gold/15 bg-black/40 p-4">
                    <label
                      htmlFor={termsId}
                      className="flex cursor-pointer items-start gap-3 text-xs text-neutral-300"
                    >
                      <input
                        id={termsId}
                        type="checkbox"
                        name="terms_accepted"
                        checked={terms}
                        onChange={(e) => setTerms(e.target.checked)}
                        className="mt-0.5 size-4 shrink-0 cursor-pointer rounded accent-[#d4af37]"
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
                      className="flex cursor-pointer items-start gap-3 text-xs text-neutral-400"
                    >
                      <input
                        id={marketingId}
                        type="checkbox"
                        name="marketing_opt_in"
                        checked={marketing}
                        onChange={(e) => setMarketing(e.target.checked)}
                        className="mt-0.5 size-4 shrink-0 cursor-pointer rounded accent-[#d4af37]"
                      />
                      <span className="leading-relaxed">
                        Receive confidential member previews for new partner openings and seasonal
                        privileges.
                      </span>
                    </label>
                  </div>
                </>
              )}
            </motion.div>
          </AnimatePresence>

          {failure && (
            <div className="mt-5">
              <FormMessage tone="error">{failure}</FormMessage>
            </div>
          )}
        </div>

        {/* Navigation */}
        <div className="flex flex-col-reverse gap-3 border-t border-white/[0.07] bg-black/30 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-9">
          {step > 0 ? (
            <Button
              type="button"
              variant="outline"
              onClick={() => go(step - 1)}
              disabled={busy}
              className="w-full sm:w-auto"
            >
              <ArrowLeft aria-hidden className="mr-2 size-4" /> Back
            </Button>
          ) : (
            <p className="text-center text-xs text-neutral-400 sm:text-left">
              Already a member?{" "}
              <Link
                href="/login"
                className="font-medium text-gold-light underline underline-offset-4 hover:text-white"
              >
                Sign in
              </Link>
            </p>
          )}

          <Button
            type="submit"
            size="lg"
            arrow
            disabled={busy}
            className="w-full shadow-[0_8px_30px_-8px_rgba(212,175,55,0.5)] sm:w-auto sm:min-w-56"
          >
            {last ? (busy ? "Forging Your Membership Pass…" : "Issue Membership Pass") : "Continue"}
          </Button>
        </div>
      </form>
    </div>
  );
}
