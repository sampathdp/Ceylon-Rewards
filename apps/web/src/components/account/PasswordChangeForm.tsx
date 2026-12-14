"use client";

import { useState } from "react";
import { Button } from "@/components/ui/Button";
import { Field, FormMessage } from "@/components/ui/Field";
import { ApiError } from "@/lib/api/errors";
import { changePassword } from "@/lib/auth/customer-client";
import { firstFieldError } from "@/lib/account/format";

/** Change the sign-in password. The API re-checks the current password and the password policy. */
export function PasswordChangeForm() {
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [message, setMessage] = useState<{ tone: "success" | "error"; text: string } | null>(null);
  const [busy, setBusy] = useState(false);

  async function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const form = e.currentTarget;
    const f = new FormData(form);
    const password = String(f.get("password") ?? "");
    const confirmation = String(f.get("password_confirmation") ?? "");
    setErrors({});
    setMessage(null);
    if (password !== confirmation) {
      setErrors({ password_confirmation: ["The two new passwords do not match."] });
      return;
    }
    setBusy(true);
    try {
      await changePassword({
        current_password: String(f.get("current_password") ?? ""),
        password,
        password_confirmation: confirmation,
      });
      form.reset();
      setMessage({ tone: "success", text: "Your password was changed." });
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
        setMessage({ tone: "error", text: "We could not change your password. Please try again." });
      }
    } finally {
      setBusy(false);
    }
  }

  return (
    <form onSubmit={onSubmit} noValidate className="grid gap-5 sm:grid-cols-2">
      <Field
        name="current_password"
        label="Current password"
        type="password"
        autoComplete="current-password"
        required
        className="sm:col-span-2"
        error={firstFieldError(errors, "current_password")}
      />
      <Field
        name="password"
        label="New password"
        type="password"
        autoComplete="new-password"
        required
        hint="At least 8 characters. Avoid a password you use elsewhere."
        error={firstFieldError(errors, "password")}
      />
      <Field
        name="password_confirmation"
        label="Repeat new password"
        type="password"
        autoComplete="new-password"
        required
        error={firstFieldError(errors, "password_confirmation")}
      />
      {message && (
        <div className="sm:col-span-2">
          <FormMessage tone={message.tone}>{message.text}</FormMessage>
        </div>
      )}
      <div className="sm:col-span-2">
        <Button type="submit" variant="outline" disabled={busy}>
          {busy ? "Changing…" : "Change password"}
        </Button>
      </div>
    </form>
  );
}
