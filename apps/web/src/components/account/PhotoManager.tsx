"use client";

import { useRef, useState } from "react";
import { Camera, User } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { FormMessage } from "@/components/ui/Field";
import { ApiError } from "@/lib/api/errors";
import { removePhoto, uploadPhoto } from "@/lib/auth/customer-client";
import { accountChanged, myPhotoUrl } from "@/lib/auth/use-account";
import { firstFieldError } from "@/lib/account/format";

const MAX_BYTES = 2 * 1024 * 1024;
const TYPES = ["image/jpeg", "image/png", "image/webp"];

/**
 * Upload / replace / remove the profile photo. The checks here only save a round trip
 * for obvious mistakes; the API sniffs the real file, re-encodes it and enforces the limits.
 */
export function PhotoManager({ hasPhoto }: { hasPhoto: boolean }) {
  const input = useRef<HTMLInputElement>(null);
  const [message, setMessage] = useState<{ tone: "success" | "error"; text: string } | null>(null);
  const [busy, setBusy] = useState(false);
  // Changes with every upload so the browser fetches the new picture, not its cached copy.
  const [version, setVersion] = useState(0);

  async function onPick(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    e.target.value = ""; // allow picking the same file again
    if (!file) return;

    if (!TYPES.includes(file.type))
      return setMessage({ tone: "error", text: "Choose a JPEG, PNG or WebP image." });
    if (file.size > MAX_BYTES)
      return setMessage({ tone: "error", text: "The photo must be 2 MB or smaller." });

    setBusy(true);
    setMessage(null);
    try {
      await uploadPhoto(file);
      setVersion((v) => v + 1);
      setMessage({ tone: "success", text: "Your photo was updated." });
      accountChanged();
    } catch (error) {
      setMessage({
        tone: "error",
        text:
          error instanceof ApiError && error.status === 422
            ? (firstFieldError(error.errors, "photo") ?? "That image cannot be used.")
            : "We could not upload your photo. Please try again.",
      });
    } finally {
      setBusy(false);
    }
  }

  async function onRemove() {
    setBusy(true);
    setMessage(null);
    try {
      await removePhoto();
      setMessage({ tone: "success", text: "Your photo was removed." });
      accountChanged();
    } catch {
      setMessage({ tone: "error", text: "We could not remove your photo. Please try again." });
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="flex flex-col gap-6 sm:flex-row sm:items-center">
      <div className="relative size-28 shrink-0 overflow-hidden rounded-full border border-gold/40 bg-surface">
        {hasPhoto ? (
          // The API streams the private photo to its owner (same origin, session cookie); `version` busts the cache after a change.
          // eslint-disable-next-line @next/next/no-img-element
          <img
            src={myPhotoUrl(version)}
            alt="Your profile photo"
            className="size-full object-cover"
          />
        ) : (
          <span className="flex size-full items-center justify-center text-gold">
            <User aria-hidden className="size-10" strokeWidth={1.25} />
            <span className="sr-only">No profile photo</span>
          </span>
        )}
      </div>

      <div>
        <div className="flex flex-wrap gap-3">
          <Button
            type="button"
            variant="outline"
            disabled={busy}
            onClick={() => input.current?.click()}
          >
            <Camera aria-hidden className="size-4" />
            {hasPhoto ? "Change photo" : "Upload photo"}
          </Button>
          {hasPhoto && (
            <Button type="button" variant="ghost" disabled={busy} onClick={onRemove}>
              Remove
            </Button>
          )}
        </div>
        <input
          ref={input}
          type="file"
          accept="image/jpeg,image/png,image/webp"
          className="sr-only"
          onChange={onPick}
          aria-label="Choose a profile photo"
          tabIndex={-1}
        />
        <p className="mt-3 text-xs text-muted">
          Optional. JPEG, PNG or WebP, up to 2 MB, at least 256 × 256 pixels. Only you can see it.
          Your verification selfie is kept separately.
        </p>
        {message && (
          <div className="mt-4">
            <FormMessage tone={message.tone}>{message.text}</FormMessage>
          </div>
        )}
      </div>
    </div>
  );
}
