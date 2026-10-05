"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import { Button } from "@/components/ui/Button";
import { Field, FormMessage } from "@/components/ui/Field";
import { ApiError } from "@/lib/api/errors";
import { updateProfile } from "@/lib/auth/customer-client";
import { firstFieldError } from "@/lib/account/format";
import type { MyProfile } from "@/lib/account/types";

/** Name and mobile only. Email, membership and card details are not editable here (or anywhere by the member). */
export function ProfileForm({ profile }: { profile: MyProfile }) {
  const router = useRouter();
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [message, setMessage] = useState<{ tone: "success" | "error"; text: string } | null>(null);
  const [busy, setBusy] = useState(false);

  async function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    setBusy(true);
    setErrors({});
    setMessage(null);
    try {
      await updateProfile({
        first_name: String(f.get("first_name") ?? "").trim(),
        last_name: String(f.get("last_name") ?? "").trim(),
        phone: String(f.get("phone") ?? "").replace(/[\s-]/g, "") || null,
      });
      setMessage({ tone: "success", text: "Your details were saved." });
      router.refresh();
    } catch (error) {
      if (error instanceof ApiError && error.status === 422) {
        setErrors(error.errors);
        setMessage({ tone: "error", text: "Please check the highlighted fields." });
      } else {
        setMessage({ tone: "error", text: "We could not save your details. Please try again." });
      }
    } finally {
      setBusy(false);
    }
  }

  return (
    <form onSubmit={onSubmit} noValidate className="grid gap-5 sm:grid-cols-2">
      <Field
        name="first_name"
        label="First name"
        autoComplete="given-name"
        defaultValue={profile.first_name ?? ""}
        required
        error={firstFieldError(errors, "first_name")}
      />
      <Field
        name="last_name"
        label="Last name"
        autoComplete="family-name"
        defaultValue={profile.last_name ?? ""}
        required
        error={firstFieldError(errors, "last_name")}
      />
      <Field
        name="phone"
        label="Mobile"
        type="tel"
        autoComplete="tel"
        defaultValue={profile.phone ?? ""}
        placeholder="+94771234567"
        hint="International format, starting with +94. Leave empty to remove."
        className="sm:col-span-2"
        error={firstFieldError(errors, "phone")}
      />
      {message && (
        <div className="sm:col-span-2">
          <FormMessage tone={message.tone}>{message.text}</FormMessage>
        </div>
      )}
      <div className="sm:col-span-2">
        <Button type="submit" disabled={busy}>
          {busy ? "Saving…" : "Save changes"}
        </Button>
      </div>
    </form>
  );
}
