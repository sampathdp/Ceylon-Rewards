"use client";

import { useState } from "react";
import { Button } from "@/components/ui/Button";
import { Field, FormMessage } from "@/components/ui/Field";
import { ApiError } from "@/lib/api/errors";
import { requestEmailChange } from "@/lib/auth/customer-client";
import { firstFieldError } from "@/lib/account/format";

/**
 * Changing the login email takes your password and a click on a link sent to the NEW
 * address. Until you click it, nothing changes and the old address keeps working.
 */
export function EmailChangeForm({ currentEmail }: { currentEmail: string }) {
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [message, setMessage] = useState<{ tone: "success" | "error"; text: string } | null>(null);
  const [busy, setBusy] = useState(false);

  async function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const form = e.currentTarget;
    const f = new FormData(form);
    setBusy(true);
    setErrors({});
    setMessage(null);
    try {
      await requestEmailChange({
        email: String(f.get("email") ?? "").trim(),
        current_password: String(f.get("current_password") ?? ""),
      });
      form.reset();
      setMessage({
        tone: "success",
        text: "If that address can be used, we have sent a confirmation link to it. Your email changes only after you open it.",
      });
    } catch (error) {
      if (error instanceof ApiError && error.status === 422) {
        setErrors(error.errors);
        setMessage({ tone: "error", text: "Please check the highlighted fields." });
      } else if (error instanceof ApiError && error.status === 429) {
        setMessage({
          tone: "error",
          text: "Too many attempts. Please wait a minute and try again.",
        });
      } else {
        setMessage({ tone: "error", text: "We could not start the change. Please try again." });
      }
    } finally {
      setBusy(false);
    }
  }

  return (
    <form onSubmit={onSubmit} noValidate className="grid gap-5">
      <p className="text-sm text-muted">
        Your sign-in email is <span className="text-foreground">{currentEmail}</span>.
      </p>
      <Field
        name="email"
        label="New email"
        type="email"
        autoComplete="email"
        required
        error={firstFieldError(errors, "email")}
      />
      <Field
        name="current_password"
        label="Current password"
        type="password"
        autoComplete="current-password"
        required
        hint="We ask for it to make sure this is really you."
        error={firstFieldError(errors, "current_password")}
      />
      {message && <FormMessage tone={message.tone}>{message.text}</FormMessage>}
      <div>
        <Button type="submit" variant="outline" disabled={busy}>
          {busy ? "Sending…" : "Send confirmation link"}
        </Button>
      </div>
    </form>
  );
}
