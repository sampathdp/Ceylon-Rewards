"use client";

import { useSearchParams } from "next/navigation";
import { Button } from "@/components/ui/Button";
import { ResetPasswordForm } from "@/components/account/ResetPasswordForm";

/** The link from the email carries the token and address in its query string; read in the browser. */
export function ResetPasswordPanel() {
  const params = useSearchParams();
  const token = params.get("token") ?? "";
  const email = params.get("email") ?? "";

  return token && email ? (
    <ResetPasswordForm token={token} email={email} />
  ) : (
    <div className="rounded-3xl border border-dashed border-line-strong p-10 text-center">
      <h2 className="font-serif text-3xl">This link is not valid.</h2>
      <p className="mt-2 text-muted">Reset links work once and expire after an hour.</p>
      <div className="mt-6">
        <Button href="/forgot-password">Request a new link</Button>
      </div>
    </div>
  );
}
