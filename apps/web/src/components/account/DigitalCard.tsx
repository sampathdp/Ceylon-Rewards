"use client";

import { useEffect, useRef, useState } from "react";
import { QrCode, ShieldAlert } from "lucide-react";
import QRCode from "qrcode";
import Image from "next/image";
import { Button } from "@/components/ui/Button";
import { FormMessage } from "@/components/ui/Field";
import { StatusBadge } from "@/components/account/StatusBadge";
import { ApiError } from "@/lib/api/errors";
import { issueQr } from "@/lib/auth/customer-client";
import { STATUS, formatDate } from "@/lib/account/format";
import type { MyCard } from "@/lib/account/types";

/** How long a shown QR stays on screen before it is hidden again. */
const SHOW_SECONDS = 120;

/**
 * The member's digital card: name, membership number, expiry, status and QR, and nothing
 * else (no email, phone, address or birth date). The QR is never stored in the page's
 * markup or the browser's storage: it is requested when the member asks, drawn into
 * memory, and hidden again after two minutes or when they leave.
 */
export function DigitalCard({ card }: { card: MyCard }) {
  const owner = card.organization ?? card.programme;
  const [qr, setQr] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [left, setLeft] = useState(0);
  const timer = useRef<ReturnType<typeof setInterval>>(undefined);

  useEffect(() => () => clearInterval(timer.current), []);

  function hide() {
    clearInterval(timer.current);
    setQr(null);
  }

  async function show() {
    setBusy(true);
    setError(null);
    try {
      const payload = await issueQr();
      setQr(await QRCode.toDataURL(payload, { errorCorrectionLevel: "M", margin: 2, width: 320 }));
      setLeft(SHOW_SECONDS);
      clearInterval(timer.current);
      timer.current = setInterval(() => {
        setLeft((s) => {
          if (s <= 1) {
            hide();
            return 0;
          }
          return s - 1;
        });
      }, 1000);
    } catch (err) {
      setError(
        err instanceof ApiError && err.status === 409
          ? "Your card cannot be used right now. Please contact us for details."
          : err instanceof ApiError && err.status === 429
            ? "Please wait a moment before showing your QR again."
            : "We could not load your QR. Please try again.",
      );
    } finally {
      setBusy(false);
    }
  }

  const usable = card.qr_available;

  return (
    <div className="mx-auto max-w-xl">
      <article
        aria-label={`${owner?.name ?? "Ceylon Rewards"} digital card`}
        style={owner ? { borderColor: owner.primary_color } : undefined}
        className="relative isolate overflow-hidden rounded-[24px] border border-gold/40 bg-gradient-to-br from-[#16130e] via-[#0b0a08] to-[#050505] p-6 shadow-[0_35px_80px_-25px_rgba(0,0,0,0.95),0_0_60px_-15px_rgba(212,175,55,0.22)] sm:p-8"
      >
        <div
          aria-hidden
          className="pointer-events-none absolute -right-16 -top-16 -z-10 size-56 rounded-full bg-gold/10 blur-3xl"
        />
        <header className="flex items-start justify-between gap-4">
          <div className="flex items-center gap-3">
            {owner?.logo_url && (
              <Image
                src={owner.logo_url}
                alt=""
                width={48}
                height={48}
                className="size-12 rounded object-contain"
                unoptimized
              />
            )}
            <div>
              <p
                className="font-serif text-2xl text-gold-light"
                style={owner ? { color: owner.secondary_color } : undefined}
              >
                {owner?.name ?? "Ceylon Rewards"}
              </p>
              <p className="text-[10px] font-semibold uppercase tracking-[0.2em] text-gold/80">
                Digital membership
              </p>
            </div>
          </div>
          <StatusBadge status={card.status} />
        </header>

        <div className="mt-8 grid gap-6 sm:grid-cols-[1fr_auto] sm:items-end">
          <dl className="space-y-5">
            <div>
              <dt className="text-[10px] font-semibold uppercase tracking-[0.28em] text-muted">
                Member
              </dt>
              <dd className="mt-1 font-serif text-3xl text-white">{card.holder_name}</dd>
            </div>
            <div className="grid grid-cols-2 gap-4">
              <div>
                <dt className="text-[10px] font-semibold uppercase tracking-[0.28em] text-muted">
                  Membership no.
                </dt>
                <dd className="mt-1 font-mono text-sm tracking-widest text-gold-light">
                  {card.membership_number}
                </dd>
              </div>
              <div>
                <dt className="text-[10px] font-semibold uppercase tracking-[0.28em] text-muted">
                  {card.status === "expired" ? "Expired" : "Valid until"}
                </dt>
                <dd className="mt-1 text-sm text-foreground">{formatDate(card.expires_at)}</dd>
              </div>
            </div>
          </dl>

          {/* QR tile. White background on purpose: scanners need the contrast. */}
          <div className="mx-auto flex size-44 items-center justify-center rounded-2xl bg-white p-2 sm:mx-0">
            {qr ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img src={qr} alt="Your membership QR code" className="size-full" />
            ) : (
              <span className="flex flex-col items-center gap-2 px-3 text-center text-xs text-neutral-500">
                {usable ? (
                  <QrCode aria-hidden className="size-9 text-neutral-400" strokeWidth={1.25} />
                ) : (
                  <ShieldAlert aria-hidden className="size-9 text-neutral-400" strokeWidth={1.25} />
                )}
                {usable ? "QR hidden" : "QR unavailable"}
              </span>
            )}
          </div>
        </div>
      </article>

      <div className="mt-8 space-y-4 text-center">
        {usable ? (
          qr ? (
            <>
              <p role="status" className="text-sm text-muted">
                Show this to the partner. It hides in {left} s.
              </p>
              <Button type="button" variant="outline" onClick={hide}>
                Hide QR
              </Button>
            </>
          ) : (
            <>
              <Button type="button" size="lg" disabled={busy} onClick={show}>
                <QrCode aria-hidden className="size-5" />
                {busy ? "Preparing…" : "Show my QR"}
              </Button>
              <p className="mx-auto max-w-sm text-xs text-muted">
                Showing your QR creates a new code and retires the previous one, so an old
                screenshot stops working.
              </p>
            </>
          )
        ) : (
          <FormMessage tone="error">
            {card.status === "active"
              ? "Your digital card is not available right now. Please contact us for help."
              : STATUS[card.status].message}
          </FormMessage>
        )}
        {error && <FormMessage tone="error">{error}</FormMessage>}
      </div>
    </div>
  );
}
