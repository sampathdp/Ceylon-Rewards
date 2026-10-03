"use client";

import { useState } from "react";
import { useSearchParams } from "next/navigation";
import { CheckCircle2 } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { LiveSelfie } from "@/components/membership/LiveSelfie";

/** Phone side of the QR hand-off: capture live, then send to the waiting laptop session. */
export function SelfieUpload() {
  const token = useSearchParams().get("token") ?? "";
  const [image, setImage] = useState<string | null>(null);
  const [status, setStatus] = useState<"idle" | "sending" | "done" | "error">("idle");
  const [message, setMessage] = useState("");

  async function send() {
    if (!image) return;
    setStatus("sending");
    try {
      const res = await fetch(`/api/selfie-session/${token}`, {
        method: "PUT",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ image }),
      });
      if (res.ok) {
        setStatus("done");
        return;
      }
      const data = (await res.json().catch(() => ({}))) as { error?: string };
      setMessage(data.error ?? "Upload failed.");
    } catch {
      setMessage("Network error. Try again.");
    }
    setStatus("error");
  }

  if (status === "done") {
    return (
      <div role="status" className="rounded-3xl border border-gold/40 bg-gold/5 p-10 text-center">
        <CheckCircle2 aria-hidden className="mx-auto size-14 text-gold" strokeWidth={1.25} />
        <h2 className="mt-5 font-serif text-3xl font-medium">Selfie sent.</h2>
        <p className="mt-2 text-muted">
          Go back to your computer to finish registration. You can close this tab.
        </p>
      </div>
    );
  }

  return (
    <div>
      <LiveSelfie value={image} onChange={setImage} />
      {image && (
        <div className="mt-6 text-center">
          <Button type="button" size="lg" onClick={send} disabled={status === "sending"}>
            {status === "sending" ? "Sending…" : "Use this photo"}
          </Button>
          {status === "error" && (
            <p role="alert" className="mt-3 text-sm text-red-300">
              {message}
            </p>
          )}
        </div>
      )}
    </div>
  );
}
