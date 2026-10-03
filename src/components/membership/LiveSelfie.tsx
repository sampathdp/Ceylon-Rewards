"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import { Camera, RotateCcw, ScanFace, ShieldCheck } from "lucide-react";
import { Button } from "@/components/ui/Button";

type Props = {
  value: string | null;
  onChange: (dataUrl: string | null) => void;
  error?: string;
  /** Called when no usable camera exists, so the parent can offer another route. */
  onNoCamera?: () => void;
};

const rules = [
  "Remove mask, helmet, cap and sunglasses",
  "Look straight at the camera",
  "Good lighting, plain background",
  "Only you in the frame",
];

/** Live camera capture only — no file upload, so the photo is always a fresh selfie. */
export function LiveSelfie({ value, onChange, error, onNoCamera }: Props) {
  const videoRef = useRef<HTMLVideoElement>(null);
  const streamRef = useRef<MediaStream | null>(null);
  const [active, setActive] = useState(false);
  const [camError, setCamError] = useState<string | null>(null);
  const [confirmed, setConfirmed] = useState(false);

  const stop = useCallback(() => {
    streamRef.current?.getTracks().forEach((t) => t.stop());
    streamRef.current = null;
    setActive(false);
  }, []);

  useEffect(() => stop, [stop]);

  async function start() {
    setCamError(null);
    if (!navigator.mediaDevices?.getUserMedia) {
      if (onNoCamera) onNoCamera();
      else setCamError("Camera is not supported in this browser.");
      return;
    }
    try {
      const stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: "user", width: { ideal: 720 }, height: { ideal: 720 } },
        audio: false,
      });
      streamRef.current = stream;
      setActive(true);
      requestAnimationFrame(() => {
        if (videoRef.current) {
          videoRef.current.srcObject = stream;
          void videoRef.current.play();
        }
      });
    } catch (e) {
      const name = e instanceof DOMException ? e.name : "";
      if (onNoCamera && (name === "NotFoundError" || name === "OverconstrainedError" || name === "NotReadableError")) {
        onNoCamera();
        return;
      }
      setCamError("Camera access was blocked. Allow camera permission and try again.");
    }
  }

  async function capture() {
    const video = videoRef.current;
    if (!video || !video.videoWidth) return;
    // Best-effort face check where the browser supports it (Chromium). Not a substitute for server-side review.
    const FD = (window as unknown as { FaceDetector?: new () => { detect: (v: HTMLVideoElement) => Promise<unknown[]> } }).FaceDetector;
    if (FD) {
      try {
        const faces = await new FD().detect(video);
        if (faces.length !== 1) {
          setCamError(faces.length ? "Only one face should be in the photo." : "No face found. Face the camera in good light.");
          return;
        }
      } catch {
        /* detector unavailable — fall through */
      }
    }
    setCamError(null);
    const size = Math.min(video.videoWidth, video.videoHeight);
    const canvas = document.createElement("canvas");
    canvas.width = 640;
    canvas.height = 640;
    const ctx = canvas.getContext("2d");
    if (!ctx) return;
    // Mirror to match the preview, crop to a centred square
    ctx.translate(canvas.width, 0);
    ctx.scale(-1, 1);
    ctx.drawImage(
      video,
      (video.videoWidth - size) / 2,
      (video.videoHeight - size) / 2,
      size,
      size,
      0,
      0,
      640,
      640,
    );
    onChange(canvas.toDataURL("image/jpeg", 0.85));
    stop();
  }

  function retake() {
    onChange(null);
    void start();
  }

  return (
    <div>
      {!value && (
        <div className="mb-6 rounded-2xl border border-gold/30 bg-gold/5 p-5">
          <p className="flex items-center gap-2 text-sm font-semibold text-gold-light">
            <ScanFace aria-hidden className="size-5" /> This photo identifies you when your card is used in shops
          </p>
          <ul className="mt-3 grid gap-2 text-sm text-foreground/80 sm:grid-cols-2">
            {rules.map((r) => (
              <li key={r} className="flex gap-2">
                <span aria-hidden className="mt-2 size-1 shrink-0 rounded-full bg-gold" />
                {r}
              </li>
            ))}
          </ul>
          <label className="mt-4 flex cursor-pointer items-start gap-3 text-sm text-foreground/90">
            <input
              type="checkbox"
              checked={confirmed}
              onChange={(e) => setConfirmed(e.target.checked)}
              className="mt-0.5 size-5 shrink-0 accent-[#d4af37]"
            />
            I confirm my face is fully visible: no mask, helmet, cap or sunglasses.
          </label>
        </div>
      )}

      <div
        className={`relative mx-auto aspect-square w-full max-w-[320px] overflow-hidden rounded-full border-2 bg-surface ${
          error ? "border-red-400/70" : "border-gold/50"
        } shadow-[0_0_50px_-15px_rgba(212,175,55,0.5)]`}
      >
        {value ? (
          // eslint-disable-next-line @next/next/no-img-element
          <img src={value} alt="Your captured selfie" className="size-full object-cover" />
        ) : active ? (
          <video ref={videoRef} playsInline muted className="size-full -scale-x-100 object-cover" />
        ) : (
          <div className="flex size-full flex-col items-center justify-center gap-3 text-muted">
            <Camera aria-hidden className="size-10 text-gold" strokeWidth={1.25} />
            <span className="px-8 text-center text-sm">Take a live selfie to verify it&apos;s you</span>
          </div>
        )}
      </div>

      <div className="mt-6 flex flex-wrap items-center justify-center gap-3">
        {value ? (
          <Button type="button" variant="outline" onClick={retake}>
            <RotateCcw aria-hidden className="mr-2 size-4" /> Retake
          </Button>
        ) : active ? (
          <Button type="button" onClick={capture}>
            <Camera aria-hidden className="mr-2 size-4" /> Capture
          </Button>
        ) : (
          <Button type="button" onClick={start} disabled={!confirmed}>
            <Camera aria-hidden className="mr-2 size-4" /> Open camera
          </Button>
        )}
      </div>

      {(camError || error) && (
        <p role="alert" className="mt-3 text-center text-sm text-red-300">
          {camError ?? error}
        </p>
      )}
      <p className="mt-4 flex items-center justify-center gap-2 text-xs text-muted">
        <ShieldCheck aria-hidden className="size-4 text-gold" /> Used only to verify your identity on your card.
      </p>
    </div>
  );
}
