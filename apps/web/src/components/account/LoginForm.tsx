"use client";

import Link from "next/link";
import { useState, useEffect } from "react";
import { Smartphone, KeyRound, Mail, Lock, ShieldCheck, RotateCw } from "lucide-react";
import { motion, AnimatePresence } from "motion/react";
import { Button } from "@/components/ui/Button";
import { FormMessage } from "@/components/ui/Field";
import { AuthField } from "./AuthField";
import { PhoneField } from "./PhoneField";
import { DEFAULT_COUNTRY, toE164 } from "@/lib/phone";
import { ApiError } from "@/lib/api/errors";
import { requestLoginCode, signIn, verifyLoginCode } from "@/lib/auth/customer-client";
import {
  destinationAfterLogin,
  getMyOrganizations,
  markEntryResolved,
  rememberedOrganization,
  resolveDestination,
} from "@/lib/auth/org-routing";
import { useGoToDestination } from "@/lib/auth/use-org-redirect";
import { accountChanged } from "@/lib/auth/use-account";

type Mode = "phone" | "email";

/** Sri Lankan mobile as typed -> what the API accepts (it normalises again). */

export function LoginForm() {
  const goTo = useGoToDestination();
  const [mode, setMode] = useState<Mode>("phone");
  const [phone, setPhone] = useState("");
  const [country, setCountry] = useState(DEFAULT_COUNTRY);
  const e164 = toE164(country, phone);
  const [codeSent, setCodeSent] = useState(false);
  const [remember, setRemember] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  // 60-second resend cooldown timer
  const [resendCooldown, setResendCooldown] = useState(0);

  useEffect(() => {
    if (resendCooldown <= 0) return;
    const t = setInterval(() => setResendCooldown((prev) => prev - 1), 1000);
    return () => clearInterval(t);
  }, [resendCooldown]);

  function fail(err: unknown, fallback: string) {
    setError(
      err instanceof ApiError && err.status === 429
        ? "Too many attempts. Please wait a few minutes and try again."
        : err instanceof ApiError && err.status === 401
          ? mode === "phone"
            ? "That code is incorrect or has expired. Please request a new one."
            : "The email address or password provided is incorrect."
          : err instanceof ApiError && err.status === 422
            ? "Enter a valid mobile number, for example 077 123 4567."
            : fallback,
    );
    setBusy(false);
  }

  // Already signed in (an existing session cookie): skip the form and route as after a login.
  useEffect(() => {
    let live = true;
    getMyOrganizations()
      .then((organizations) => {
        if (!live || !organizations) return;
        markEntryResolved();
        goTo(resolveDestination(organizations, rememberedOrganization()), "/account");
      })
      .catch(() => {}); // API unreachable: the form stays usable.
    return () => {
      live = false;
    };
  }, [goTo]);

  /**
   * After a successful sign-in the API (not the browser) says which organizations this
   * customer belongs to; `destinationAfterLogin` falls back to the account page on any error.
   */
  async function done() {
    markEntryResolved();
    accountChanged(); // The navigation bar picks up the new session.
    goTo(await destinationAfterLogin(), "/account");
  }

  function switchMode(next: Mode) {
    setMode(next);
    setError(null);
    setCodeSent(false);
  }

  async function sendCode(e?: React.FormEvent<HTMLFormElement>) {
    e?.preventDefault();
    if (!e164) {
      setError("Please enter a valid mobile number for the selected country.");
      return;
    }
    setBusy(true);
    setError(null);
    try {
      await requestLoginCode(e164 ?? "");
      setCodeSent(true);
      setResendCooldown(45);
      setBusy(false);
    } catch (err) {
      fail(err, "We could not dispatch a passcode. Please try again.");
    }
  }

  async function verify(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const code = String(new FormData(e.currentTarget).get("code") ?? "").trim();
    if (!code || code.length < 6) {
      setError("Please enter the 6-digit one-time passcode.");
      return;
    }
    setBusy(true);
    setError(null);
    try {
      await verifyLoginCode(e164 ?? "", code, remember);
      void done();
    } catch (err) {
      fail(err, "We could not sign you in. Please verify your passcode and try again.");
    }
  }

  async function onEmailSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const data = new FormData(e.currentTarget);
    setBusy(true);
    setError(null);
    try {
      await signIn(String(data.get("email") ?? ""), String(data.get("password") ?? ""), remember);
      void done();
    } catch (err) {
      fail(err, "We could not sign you in. Please check your credentials.");
    }
  }

  const rememberBox = (
    <label className="flex cursor-pointer items-center gap-2 text-xs text-neutral-300">
      <input
        type="checkbox"
        checked={remember}
        onChange={(e) => setRemember(e.target.checked)}
        className="size-4 accent-gold"
      />
      Remember me on this device
    </label>
  );

  return (
    <div className="relative isolate overflow-hidden rounded-[28px] border border-white/10 bg-[#08080a]/95 p-6 sm:p-9 shadow-[0_30px_90px_-20px_rgba(0,0,0,0.99)] backdrop-blur-2xl">
      {/* Header / Intro */}
      <div className="mb-7">
        <div className="flex items-center gap-2">
          <span className="flex size-7 items-center justify-center rounded-full border border-gold/30 bg-gold/5 text-gold-light">
            <Lock className="size-3.5" />
          </span>
          <span className="text-[10px] font-semibold uppercase tracking-[0.25em] text-gold-light">
            Private Member Access
          </span>
        </div>
        <h2 className="mt-2 font-serif text-2xl sm:text-3xl font-medium tracking-tight text-white">
          Sign In to Your Account
        </h2>
        <p className="mt-1.5 text-xs sm:text-sm text-neutral-400">
          Enter your member credentials or verify instantly via SMS passcode.
        </p>
      </div>

      {/* Luxury Mode Switcher */}
      <div
        role="tablist"
        aria-label="Sign-in method"
        className="relative mb-6 flex rounded-2xl border border-white/10 bg-black/80 p-1.5"
      >
        <button
          type="button"
          role="tab"
          aria-selected={mode === "phone"}
          className={`relative z-10 flex flex-1 items-center justify-center gap-2 rounded-xl py-2.5 text-xs sm:text-sm font-medium transition-colors duration-300 ${
            mode === "phone" ? "text-black font-semibold" : "text-neutral-400 hover:text-white"
          }`}
          onClick={() => switchMode("phone")}
        >
          {mode === "phone" && (
            <motion.div
              layoutId="loginTabIndicator"
              className="absolute inset-0 rounded-xl bg-gold-gradient shadow-[0_0_20px_rgba(212,175,55,0.5)]"
              transition={{ type: "spring", stiffness: 350, damping: 30 }}
            />
          )}
          <span className="relative z-10 flex items-center gap-2">
            <Smartphone className="size-4" />
            <span>Mobile Passcode</span>
          </span>
        </button>

        <button
          type="button"
          role="tab"
          aria-selected={mode === "email"}
          className={`relative z-10 flex flex-1 items-center justify-center gap-2 rounded-xl py-2.5 text-xs sm:text-sm font-medium transition-colors duration-300 ${
            mode === "email" ? "text-black font-semibold" : "text-neutral-400 hover:text-white"
          }`}
          onClick={() => switchMode("email")}
        >
          {mode === "email" && (
            <motion.div
              layoutId="loginTabIndicator"
              className="absolute inset-0 rounded-xl bg-gold-gradient shadow-[0_0_20px_rgba(212,175,55,0.5)]"
              transition={{ type: "spring", stiffness: 350, damping: 30 }}
            />
          )}
          <span className="relative z-10 flex items-center gap-2">
            <KeyRound className="size-4" />
            <span>Email & Password</span>
          </span>
        </button>
      </div>

      {/* Tab Panels */}
      <AnimatePresence mode="wait">
        {mode === "phone" && !codeSent && (
          <motion.form
            key="phone-input"
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: -8 }}
            onSubmit={sendCode}
            noValidate
            className="grid gap-5"
          >
            <PhoneField
              label="Registered Mobile Number"
              hint="We will text a secure 6-digit one-time passcode."
              required
              country={country}
              onCountryChange={setCountry}
              value={phone}
              onChange={setPhone}
            />

            {error && <FormMessage tone="error">{error}</FormMessage>}

            <Button
              type="submit"
              size="lg"
              arrow
              disabled={busy}
              className="w-full shadow-[0_8px_30px_-8px_rgba(212,175,55,0.5)]"
            >
              {busy ? "Dispatching Passcode…" : "Send One-Time Passcode"}
            </Button>
          </motion.form>
        )}

        {mode === "phone" && codeSent && (
          <motion.form
            key="code-verify"
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: -8 }}
            onSubmit={verify}
            className="grid gap-5"
          >
            {/* Status reassurance banner */}
            <div className="rounded-2xl border border-gold/30 bg-gold/[0.06] p-4 text-xs">
              <div className="flex items-center gap-2 font-medium text-gold-light">
                <ShieldCheck className="size-4 text-gold" />
                <span>Passcode Dispatched</span>
              </div>
              <p className="mt-1 text-neutral-300">
                A 6-digit access code is on its way to{" "}
                <strong className="text-white">{e164}</strong>. Code valid for 5 minutes.
              </p>
            </div>

            <AuthField
              name="code"
              label="6-Digit Verification Code"
              inputMode="numeric"
              autoComplete="one-time-code"
              pattern="\d{6}"
              maxLength={6}
              placeholder="••••••"
              required
              autoFocus
              className="text-center font-mono tracking-[0.5em] text-xl"
            />

            {rememberBox}

            {error && <FormMessage tone="error">{error}</FormMessage>}

            <Button
              type="submit"
              size="lg"
              arrow
              disabled={busy}
              className="w-full shadow-[0_8px_30px_-8px_rgba(212,175,55,0.5)]"
            >
              {busy ? "Verifying Credentials…" : "Verify Passcode & Enter"}
            </Button>

            <div className="flex items-center justify-between text-xs text-neutral-400">
              <button
                type="button"
                disabled={busy || resendCooldown > 0}
                onClick={() => sendCode()}
                className="inline-flex items-center gap-1.5 text-gold-light underline underline-offset-4 hover:text-white disabled:opacity-50 disabled:no-underline"
              >
                <RotateCw className={`size-3 ${busy ? "animate-spin" : ""}`} />
                <span>
                  {resendCooldown > 0 ? `Resend code in ${resendCooldown}s` : "Resend fresh code"}
                </span>
              </button>

              <button
                type="button"
                onClick={() => switchMode("phone")}
                className="text-neutral-400 underline underline-offset-4 hover:text-white"
              >
                Change mobile number
              </button>
            </div>
          </motion.form>
        )}

        {mode === "email" && (
          <motion.form
            key="email-form"
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: -8 }}
            onSubmit={onEmailSubmit}
            className="grid gap-5"
          >
            <AuthField
              name="email"
              label="Email Address"
              type="email"
              autoComplete="email"
              placeholder="member@ceylonrewards.com"
              icon={<Mail className="size-4.5" />}
              required
            />

            <AuthField
              name="password"
              label="Password"
              type="password"
              autoComplete="current-password"
              placeholder="••••••••••••"
              icon={<Lock className="size-4.5" />}
              allowPasswordToggle
              required
            />

            {error && <FormMessage tone="error">{error}</FormMessage>}

            <div className="flex items-center justify-between text-xs">
              {rememberBox}
              <Link
                href="/forgot-password"
                className="text-gold-light underline underline-offset-4 hover:text-white transition-colors"
              >
                Forgot your password?
              </Link>
            </div>

            <Button
              type="submit"
              size="lg"
              arrow
              disabled={busy}
              className="w-full shadow-[0_8px_30px_-8px_rgba(212,175,55,0.5)]"
            >
              {busy ? "Authorizing Session…" : "Sign In to Member Portal"}
            </Button>
          </motion.form>
        )}
      </AnimatePresence>

      {/* Footer Registration Callout */}
      <div className="mt-8 border-t border-gold/15 pt-5 text-center">
        <p className="text-xs text-neutral-400">
          Not a member of the circle yet?{" "}
          <Link
            href="/register"
            className="font-medium text-gold-light underline underline-offset-4 hover:text-white transition-colors"
          >
            Apply for your membership pass
          </Link>
        </p>
      </div>
    </div>
  );
}
