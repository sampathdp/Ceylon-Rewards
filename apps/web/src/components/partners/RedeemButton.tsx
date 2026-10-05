"use client";

import { useEffect, useRef, useState } from "react";
import { AnimatePresence, motion } from "motion/react";
import { QrCode, X } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { MembershipCard } from "@/components/membership/MembershipCard";

/** `benefit` is the ready-made privilege text, e.g. "15% off" or "Free dessert". */
export function RedeemButton({ partner, benefit }: { partner: string; benefit: string }) {
  const [open, setOpen] = useState(false);
  const closeRef = useRef<HTMLButtonElement>(null);

  useEffect(() => {
    if (!open) return;
    closeRef.current?.focus();
    const prev = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    const onKey = (e: KeyboardEvent) => e.key === "Escape" && setOpen(false);
    window.addEventListener("keydown", onKey);
    return () => {
      document.body.style.overflow = prev;
      window.removeEventListener("keydown", onKey);
    };
  }, [open]);

  return (
    <>
      <Button onClick={() => setOpen(true)} size="lg" className="shrink-0">
        <QrCode aria-hidden className="size-5" strokeWidth={1.5} />
        Show QR / Redeem
      </Button>
      <AnimatePresence>
        {open && (
          <motion.div
            className="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 p-5 backdrop-blur-md"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={() => setOpen(false)}
          >
            <motion.div
              role="dialog"
              aria-modal="true"
              aria-label={`Redeem ${benefit} at ${partner}`}
              onClick={(e) => e.stopPropagation()}
              className="w-full max-w-md rounded-3xl border border-line-strong bg-[#0b0b0b] p-7"
              initial={{ y: 30, scale: 0.97 }}
              animate={{ y: 0, scale: 1 }}
              exit={{ y: 20, opacity: 0 }}
              transition={{ duration: 0.4, ease: [0.22, 1, 0.36, 1] }}
            >
              <div className="flex items-start justify-between gap-4">
                <div>
                  <p className="text-[11px] font-semibold uppercase tracking-[0.28em] text-gold">
                    Redeem offer
                  </p>
                  <h2 className="mt-2 font-serif text-3xl font-medium">
                    {benefit} at {partner}
                  </h2>
                </div>
                <button
                  ref={closeRef}
                  onClick={() => setOpen(false)}
                  aria-label="Close"
                  className="flex size-10 shrink-0 items-center justify-center rounded-full border border-line-strong"
                >
                  <X className="size-4" />
                </button>
              </div>
              <MembershipCard side="back" className="mt-6" />
              <p className="mt-5 text-center text-sm text-muted">
                Show your own Ceylon Rewards card or QR code to the partner to verify your
                membership. The card above is an illustration.
              </p>
            </motion.div>
          </motion.div>
        )}
      </AnimatePresence>
    </>
  );
}
