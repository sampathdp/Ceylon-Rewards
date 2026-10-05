"use client";

import { useState } from "react";
import { Button } from "@/components/ui/Button";
import { resendVerification } from "@/lib/auth/customer-client";

export function ResendVerification() {
  const [state, setState] = useState<"idle" | "sending" | "sent" | "failed">("idle");

  return (
    <div className="flex flex-wrap items-center gap-4">
      <Button
        type="button"
        size="sm"
        variant="outline"
        disabled={state === "sending" || state === "sent"}
        onClick={async () => {
          setState("sending");
          try {
            await resendVerification();
            setState("sent");
          } catch {
            setState("failed");
          }
        }}
      >
        {state === "sending" ? "Sending…" : "Resend verification email"}
      </Button>
      <span role="status" className="text-sm text-muted">
        {state === "sent" && "Sent. Check your inbox."}
        {state === "failed" && "Could not send. Please try again shortly."}
      </span>
    </div>
  );
}
