"use client";

import { useEffect, useState } from "react";
import { CheckCircle2, RotateCw } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { AuthField } from "./AuthField";
import { PhoneField } from "./PhoneField";
import { ApiError } from "@/lib/api/errors";
import { requestPhoneCode, verifyPhoneCode } from "@/lib/auth/customer-client";
import { toE164 } from "@/lib/phone";

const RESEND_SECONDS = 60;

type Props = {
  country: string;
  onCountryChange: (iso: string) => void;
  value: string;
  onChange: (value: string) => void;
  /** A form-level problem with the number (for example, it was never verified). */
  error?: string;
  /** Called with the proof once the code is accepted, and with null when the number changes. */
  onVerified: (proof: { phone: string; token: string } | null) => void;
  verified: boolean;
};

/**
 * Mobile number with its own confirmation, before the account exists: "Send OTP" texts a code,
 * a code field then opens, and "Verify" turns a correct code into a proof the registration
 * request carries. Changing the number or country afterwards discards the proof.
 */
export function PhoneVerification({
  country,
  onCountryChange,
  value,
  onChange,
  error,
  onVerified,
  verified,
}: Props) {
  const [sentTo, setSentTo] = useState<string | null>(null);
  const [code, setCode] = useState("");
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<string | null>(null);
  const [cooldown, setCooldown] = useState(0);

  const e164 = toE164(country, value);

  useEffect(() => {
    if (cooldown <= 0) return;
    const t = setTimeout(() => setCooldown((s) => s - 1), 1000);
    return () => clearTimeout(t);
  }, [cooldown]);

  /** The member edited the number: whatever was sent or verified no longer applies. */
  function reset() {
    setSentTo(null);
    setCode("");
    setMessage(null);
    setCooldown(0);
    if (verified) onVerified(null);
  }

  async function sendCode() {
    if (!e164) {
      setMessage(
        country === "LK"
          ? "Enter a valid mobile number, for example 077 123 4567."
          : "Enter a valid mobile number for the selected country.",
      );
      return;
    }
    setBusy(true);
    setMessage(null);
    try {
      await requestPhoneCode(e164);
      setSentTo(e164);
      setCode("");
      setCooldown(RESEND_SECONDS);
    } catch (err) {
      setMessage(
        err instanceof ApiError && err.status === 429
          ? "Too many attempts. Please wait a few minutes and try again."
          : "We could not send the code. Please try again.",
      );
    } finally {
      setBusy(false);
    }
  }

  async function verify() {
    if (!sentTo || !/^\d{6}$/.test(code)) {
      setMessage("Enter the 6-digit code from your SMS.");
      return;
    }
    setBusy(true);
    setMessage(null);
    try {
      const token = await verifyPhoneCode(sentTo, code);
      onVerified({ phone: sentTo, token });
    } catch (err) {
      setMessage(
        err instanceof ApiError && err.status === 429
          ? "Too many attempts. Please wait a few minutes and try again."
          : "That code is incorrect or has expired. Please request a new one.",
      );
    } finally {
      setBusy(false);
    }
  }

  const codeOpen = sentTo !== null && !verified;

  return (
    <div className="grid gap-3">
      <PhoneField
        label="Mobile Number"
        hint={
          verified
            ? undefined
            : "We will text a 6-digit code to confirm this number before you join."
        }
        country={country}
        onCountryChange={(iso) => {
          reset();
          onCountryChange(iso);
        }}
        value={value}
        onChange={(v) => {
          reset();
          onChange(v);
        }}
        required
        disabled={verified}
        error={error}
      />

      {verified ? (
        <p role="status" className="flex items-center gap-2 text-sm font-medium text-emerald-300">
          <CheckCircle2 aria-hidden className="size-4" />
          Mobile number verified
          <button
            type="button"
            onClick={reset}
            className="ml-auto text-xs font-normal text-neutral-400 underline underline-offset-4 hover:text-white"
          >
            Change number
          </button>
        </p>
      ) : (
        <>
          {!codeOpen && (
            <Button
              type="button"
              variant="outline"
              disabled={busy || !value.trim()}
              onClick={sendCode}
            >
              {busy ? "Sending…" : "Send OTP"}
            </Button>
          )}

          {codeOpen && (
            <div className="grid gap-3">
              <AuthField
                name="phone_code"
                label="6-Digit Verification Code"
                inputMode="numeric"
                autoComplete="one-time-code"
                maxLength={6}
                placeholder="••••••"
                hint={
                  <>
                    Sent to <strong className="text-gold-light">{sentTo}</strong>. Valid for 5
                    minutes.
                  </>
                }
                value={code}
                onChange={(e) => setCode(e.target.value.replace(/\D/g, ""))}
                autoFocus
                inputClassName="text-center font-mono text-xl tracking-[0.5em]"
              />
              <div className="flex flex-wrap items-center gap-3">
                <Button type="button" disabled={busy || code.length !== 6} onClick={verify}>
                  {busy ? "Checking…" : "Verify"}
                </Button>
                <button
                  type="button"
                  disabled={busy || cooldown > 0}
                  onClick={sendCode}
                  className="inline-flex items-center gap-1.5 text-xs text-gold-light underline underline-offset-4 hover:text-white disabled:no-underline disabled:opacity-50"
                >
                  <RotateCw aria-hidden className="size-3" />
                  {cooldown > 0 ? `Resend code in ${cooldown}s` : "Resend code"}
                </button>
              </div>
            </div>
          )}

          {message && (
            <p role="alert" className="text-xs font-medium text-red-300">
              {message}
            </p>
          )}
        </>
      )}
    </div>
  );
}
