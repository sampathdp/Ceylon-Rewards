"use client";

import { useState } from "react";
import { CheckCircle2 } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { Field, FormMessage } from "@/components/ui/Field";
import { ApiError } from "@/lib/api/errors";
import { resetPassword } from "@/lib/auth/customer-client";
import { firstFieldError } from "@/lib/account/format";

type Props = { token: string; email: string };

/** The token and email come from the emailed link; the API checks both and the token is single-use. */
export function ResetPasswordForm({ token, email }: Props) {
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [failure, setFailure] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [done, setDone] = useState(false);

  async function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    const password = String(f.get("password") ?? "");
    const confirmation = String(f.get("password_confirmation") ?? "");

    const next: Record<string, string[]> = {};
    if (password.length < 12) next.password = ["Use at least 12 characters."];
    if (password !== confirmation) next.password_confirmation = ["The passwords do not match."];
    setErrors(next);
    setFailure(null);
    if (Object.keys(next).length) return;

    setBusy(true);
    try {
      await resetPassword({ token, email, password, password_confirmation: confirmation });
      setDone(true);
    } catch (err) {
      if (err instanceof ApiError && err.status === 422) {
        // An invalid or expired link is reported against `email`; passwords against `password`.
        setErrors(err.errors);
        setFailure(err.errors.email?.[0] ?? "Please check the highlighted fields.");
      } else {
        setFailure("We could not reset your password. Please try again.");
      }
    } finally {
      setBusy(false);
    }
  }

  if (done) {
    return (
      <div role="status" className="rounded-3xl border border-gold/40 bg-gold/5 p-10 text-center">
        <CheckCircle2 aria-hidden className="mx-auto size-12 text-gold" strokeWidth={1.25} />
        <h2 className="mt-5 font-serif text-3xl font-medium">Password updated.</h2>
        <p className="mt-3 text-muted">You can now sign in with your new password.</p>
        <div className="mt-8">
          <Button href="/login">Sign in</Button>
        </div>
      </div>
    );
  }

  return (
    <form onSubmit={onSubmit} noValidate className="grid gap-5">
      <p className="text-sm text-muted">
        Choosing a new password for <span className="text-foreground">{email}</span>.
      </p>
      <Field
        name="password"
        label="New password"
        type="password"
        autoComplete="new-password"
        required
        hint="At least 12 characters."
        error={firstFieldError(errors, "password")}
      />
      <Field
        name="password_confirmation"
        label="Confirm new password"
        type="password"
        autoComplete="new-password"
        required
        error={firstFieldError(errors, "password_confirmation")}
      />
      {failure && <FormMessage tone="error">{failure}</FormMessage>}
      <Button type="submit" size="lg" arrow disabled={busy}>
        {busy ? "Saving…" : "Set new password"}
      </Button>
    </form>
  );
}
