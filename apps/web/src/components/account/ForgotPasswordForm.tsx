"use client";

import { useState } from "react";
import { MailCheck } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { Field, FormMessage } from "@/components/ui/Field";
import { ApiError } from "@/lib/api/errors";
import { requestPasswordReset } from "@/lib/auth/customer-client";

/** Always the same confirmation, so it cannot reveal which emails have an account. */
export function ForgotPasswordForm() {
  const [busy, setBusy] = useState(false);
  const [done, setDone] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const email = String(new FormData(e.currentTarget).get("email") ?? "").trim();
    setBusy(true);
    setError(null);
    try {
      await requestPasswordReset(email);
      setDone(true);
    } catch (err) {
      setError(
        err instanceof ApiError && err.status === 422
          ? "Please enter a valid email address."
          : err instanceof ApiError && err.status === 429
            ? "Too many requests. Please wait a few minutes and try again."
            : "We could not send the email. Please try again.",
      );
    } finally {
      setBusy(false);
    }
  }

  if (done) {
    return (
      <div role="status" className="rounded-3xl border border-gold/40 bg-gold/5 p-10 text-center">
        <MailCheck aria-hidden className="mx-auto size-12 text-gold" strokeWidth={1.25} />
        <h2 className="mt-5 font-serif text-3xl font-medium">Check your email.</h2>
        <p className="mt-3 text-muted">
          If there is an account for that address, a reset link is on its way. It expires in 60
          minutes.
        </p>
      </div>
    );
  }

  return (
    <form onSubmit={onSubmit} className="grid gap-5">
      <Field name="email" label="Email" type="email" autoComplete="email" required />
      {error && <FormMessage tone="error">{error}</FormMessage>}
      <Button type="submit" size="lg" arrow disabled={busy}>
        {busy ? "Sending…" : "Send reset link"}
      </Button>
    </form>
  );
}
