"use client";

import { useCallback, useEffect, useState } from "react";
import QRCode from "qrcode";
import { CheckCircle2, Loader2, RefreshCw, Smartphone } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { LiveSelfie } from "@/components/membership/LiveSelfie";

type Props = { value: string | null; onChange: (dataUrl: string | null) => void; error?: string };

/**
 * Devices with a camera capture the selfie directly. Devices without one (or where the
 * camera is unavailable) hand off to a phone via QR, so the photo always comes from a
 * live camera held by the person.
 */
async function detectCamera(): Promise<boolean> {
  if (!window.isSecureContext || !navigator.mediaDevices?.enumerateDevices) return false;
  try {
    const devices = await navigator.mediaDevices.enumerateDevices();
    return devices.some((d) => d.kind === "videoinput");
  } catch {
    return false;
  }
}

export function SelfieVerification({ value, onChange, error }: Props) {
  const [hasCamera, setHasCamera] = useState<boolean | null>(null);
  const [qr, setQr] = useState<string | null>(null);
  const [token, setToken] = useState<string | null>(null);
  const [state, setState] = useState<"idle" | "waiting" | "expired" | "failed">("idle");

  useEffect(() => {
    let cancelled = false;
    void detectCamera().then((ok) => {
      if (!cancelled) setHasCamera(ok);
    });
    return () => {
      cancelled = true;
    };
  }, []);

  const begin = useCallback(async () => {
    try {
      const res = await fetch("/api/selfie-session", { method: "POST" });
      const { token: t } = (await res.json()) as { token: string };
      const url = `${window.location.origin}/register/selfie?token=${t}`;
      setQr(
        await QRCode.toDataURL(url, {
          margin: 1,
          width: 240,
          color: { dark: "#0a0a0a", light: "#f5f5f5" },
        }),
      );
      setToken(t);
      setState("waiting");
    } catch {
      setState("failed");
    }
  }, []);

  useEffect(() => {
    if (hasCamera === false && !value && !token) {
      // eslint-disable-next-line react-hooks/set-state-in-effect -- kicks off the async QR handoff
      void begin();
    }
  }, [hasCamera, value, token, begin]);

  // Poll until the phone uploads the selfie
  useEffect(() => {
    if (!token || value || state !== "waiting") return;
    const id = setInterval(async () => {
      try {
        const res = await fetch(`/api/selfie-session/${token}`, { cache: "no-store" });
        if (res.status === 404) {
          setState("expired");
          return;
        }
        const data = (await res.json()) as { status: string; image?: string };
        if (data.status === "done" && data.image) onChange(data.image);
      } catch {
        /* keep polling */
      }
    }, 2000);
    return () => clearInterval(id);
  }, [token, value, state, onChange]);

  if (hasCamera === null) return <div className="h-64" aria-hidden />;
  if (hasCamera) {
    return (
      <LiveSelfie
        value={value}
        onChange={onChange}
        error={error}
        onNoCamera={() => setHasCamera(false)}
      />
    );
  }

  if (value) {
    return (
      <div className="text-center">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img
          src={value}
          alt="Selfie captured on your phone"
          className="mx-auto aspect-square w-full max-w-60 rounded-full border-2 border-gold/50 object-cover"
        />
        <p className="mt-5 flex items-center justify-center gap-2 text-sm text-gold-light">
          <CheckCircle2 aria-hidden className="size-5" /> Selfie received from your phone
        </p>
        <Button
          type="button"
          variant="outline"
          className="mt-4"
          onClick={() => {
            onChange(null);
            setToken(null);
          }}
        >
          <RefreshCw aria-hidden className="mr-2 size-4" /> Retake on phone
        </Button>
      </div>
    );
  }

  return (
    <div className="grid items-center gap-8 sm:grid-cols-[auto_1fr]">
      <div
        className={`mx-auto flex aspect-square w-full max-w-[240px] items-center justify-center overflow-hidden rounded-2xl border-2 bg-[#f5f5f5] ${
          error ? "border-red-400/70" : "border-gold/50"
        }`}
      >
        {qr ? (
          // eslint-disable-next-line @next/next/no-img-element
          <img src={qr} alt="Scan to take your selfie on your phone" className="size-full" />
        ) : (
          <Loader2 aria-hidden className="size-8 animate-spin text-[#0a0a0a]" />
        )}
      </div>

      <div>
        <p className="flex items-center gap-2 font-serif text-2xl text-white">
          <Smartphone aria-hidden className="size-6 text-gold" /> Continue on your phone
        </p>
        <p className="mt-3 text-sm leading-relaxed text-foreground/75">
          Your selfie must be taken live on a phone so we can verify you in person. Scan this code
          with your phone camera, then follow the steps. This page updates automatically.
        </p>
        <ul className="mt-4 space-y-2 text-sm text-foreground/80">
          <li>• Remove mask, helmet, cap and sunglasses</li>
          <li>• Face the camera in good light</li>
        </ul>

        {state === "waiting" && (
          <p className="mt-5 flex items-center gap-2 text-sm text-muted">
            <Loader2 aria-hidden className="size-4 animate-spin" /> Waiting for your phone…
          </p>
        )}
        {(state === "expired" || state === "failed") && (
          <div className="mt-5">
            <p className="text-sm text-red-300">
              {state === "expired" ? "This code expired." : "Could not create a code."}
            </p>
            <Button
              type="button"
              variant="outline"
              size="sm"
              className="mt-3"
              onClick={() => {
                setState("idle");
                setQr(null);
                setToken(null);
                void begin();
              }}
            >
              New code
            </Button>
          </div>
        )}
        {error && (
          <p role="alert" className="mt-4 text-sm text-red-300">
            {error}
          </p>
        )}
      </div>
    </div>
  );
}
