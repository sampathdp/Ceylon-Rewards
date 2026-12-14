"use client";

import { useEffect, useState } from "react";
import { AnimatePresence, motion, useReducedMotion } from "motion/react";
import { BadgeCheck, QrCode, ScanLine, ShieldCheck, Sparkles, CheckCircle2 } from "lucide-react";
import { Container } from "@/components/ui/Container";
import { Eyebrow, TwoTone, withCopy, type SectionCopy } from "@/components/ui/SectionHeading";
import { Reveal } from "@/components/ui/Reveal";

const stages = [
  {
    icon: ScanLine,
    title: "1. Scan QR Pass",
    body: "The partner scans your physical card or digital smartphone pass.",
  },
  {
    icon: ShieldCheck,
    title: "2. Verify Membership",
    body: "Our encrypted system validates your active tier instantly.",
  },
  {
    icon: BadgeCheck,
    title: "3. Privilege Unlocked",
    body: "The bill reflects your exclusive member discount immediately.",
  },
];

export type QrStage = { title: string; body?: string | null };

const ICONS = [ScanLine, ShieldCheck, BadgeCheck];

const DEFAULTS = {
  eyebrow: "Digital Verification",
  heading: "A gentle scan.",
  accent: "A world unlocked.",
  intro:
    "No paper coupons, no promotional promo codes to remember, no awkward negotiation. Your membership card is an effortless key to Sri Lanka's most sought-after privileges.",
  stages: stages as QrStage[],
  result: "15% Privilege",
  resultLabel: "Black Tier Member Verified",
  resultNote: "The Gallery Café • Bill Applied",
};

export function QrExperience({
  content,
}: {
  content?: SectionCopy & {
    stages?: QrStage[] | null;
    result?: string | null;
    resultLabel?: string | null;
    resultNote?: string | null;
  };
}) {
  const c = withCopy(DEFAULTS, content);
  // The terminal animates three steps; the list shows at most three.
  const shown = c.stages.slice(0, 3);
  const reduce = useReducedMotion();
  const [stage, setStage] = useState(reduce ? 2 : 0);

  useEffect(() => {
    if (reduce) return;
    const t = setInterval(() => setStage((s) => (s + 1) % 3), 3200);
    return () => clearInterval(t);
  }, [reduce]);

  return (
    <section className="relative overflow-hidden border-y border-line/80 bg-[#090807] py-24 sm:py-32">
      {/* Ambient background light */}
      <div
        aria-hidden="true"
        className="pointer-events-none absolute left-1/4 top-1/2 -z-10 h-96 w-96 -translate-y-1/2 rounded-full bg-gold/5 blur-[120px]"
      />

      <Container className="grid items-center gap-14 lg:grid-cols-2 lg:gap-16">
        <div>
          <Reveal>
            <Eyebrow>{c.eyebrow}</Eyebrow>
            <h2 className="text-balance text-4xl font-semibold leading-[1.08] tracking-tight sm:text-5xl lg:text-6xl">
              <TwoTone heading={c.heading} accent={c.accent} split />
            </h2>
            <p className="mt-6 max-w-lg text-base leading-relaxed text-foreground/75 sm:text-lg">
              {c.intro}
            </p>
          </Reveal>

          {/* Interactive Steps List */}
          <ol className="mt-10 space-y-3.5">
            {shown.map((s, i) => {
              const Icon = ICONS[i] ?? BadgeCheck;
              const active = stage === i;
              return (
                <li key={i}>
                  <button
                    type="button"
                    onClick={() => setStage(i)}
                    aria-current={active}
                    className={`group flex w-full items-center gap-5 rounded-[20px] border p-5 text-left transition-all duration-500 ${
                      active
                        ? "border-gold/60 bg-[#161310] shadow-[0_15px_35px_-10px_rgba(212,175,55,0.2)]"
                        : "border-line bg-surface/40 hover:border-line-strong hover:bg-surface/80"
                    }`}
                  >
                    <span
                      className={`flex size-12 shrink-0 items-center justify-center rounded-full border transition-all duration-500 ${
                        active
                          ? "border-gold bg-gold text-[#0a0908] shadow-[0_0_20px_rgba(212,175,55,0.5)]"
                          : "border-line text-gold group-hover:border-gold/40"
                      }`}
                    >
                      <Icon aria-hidden="true" className="size-5" strokeWidth={1.75} />
                    </span>
                    <span className="flex-1">
                      <span className="block font-serif text-lg font-medium text-foreground transition-colors group-hover:text-white">
                        {s.title}
                      </span>
                      {s.body && (
                        <span className="block mt-0.5 text-xs text-muted sm:text-sm">{s.body}</span>
                      )}
                    </span>
                  </button>
                </li>
              );
            })}
          </ol>
        </div>

        {/* Right Column: Luxury Titanium Terminal Showcase */}
        <Reveal className="mx-auto w-full max-w-md">
          <div className="relative rounded-[32px] border border-gold/30 bg-[#0b0b0b] p-7 shadow-[0_45px_90px_-25px_rgba(0,0,0,0.98),0_0_50px_-15px_rgba(212,175,55,0.18)]">
            {/* Terminal Header */}
            <div className="mb-5 flex items-center justify-between border-b border-line/60 pb-4">
              <div className="flex items-center gap-2">
                <span className="size-2 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.8)]" />
                <span className="text-[10px] font-semibold uppercase tracking-[0.26em] text-foreground/80">
                  Concierge Terminal
                </span>
              </div>
              <span className="text-[10px] font-mono uppercase tracking-widest text-gold">
                ENCRYPTED • 256-BIT
              </span>
            </div>

            {/* Terminal Display Screen */}
            <div className="relative flex aspect-square items-center justify-center overflow-hidden rounded-[24px] border border-line-strong bg-black shadow-inner">
              {/* Background grid */}
              <div
                aria-hidden="true"
                className="absolute inset-0 bg-[linear-gradient(to_right,#ffffff05_1px,transparent_1px),linear-gradient(to_bottom,#ffffff05_1px,transparent_1px)] bg-[size:24px_24px]"
              />

              <AnimatePresence mode="wait">
                {stage === 0 && (
                  <motion.div
                    key="qr"
                    className="relative flex flex-col items-center justify-center"
                    initial={{ opacity: 0, scale: 0.95 }}
                    animate={{ opacity: 1, scale: 1 }}
                    exit={{ opacity: 0, scale: 0.95 }}
                    transition={{ duration: 0.35 }}
                  >
                    <div className="relative p-6">
                      <QrCode
                        aria-hidden="true"
                        className="size-48 text-gold-light/90"
                        strokeWidth={1.25}
                      />
                      {/* Laser Scanning Beam */}
                      {!reduce && (
                        <motion.span
                          aria-hidden="true"
                          className="pointer-events-none absolute inset-x-4 h-0.5 bg-gradient-to-r from-transparent via-gold-light to-transparent shadow-[0_0_18px_3px_rgba(240,222,186,0.95)]"
                          initial={{ top: "15%" }}
                          animate={{ top: "85%" }}
                          transition={{
                            duration: 1.8,
                            ease: "easeInOut",
                            repeat: Infinity,
                            repeatType: "reverse",
                          }}
                        />
                      )}
                    </div>
                  </motion.div>
                )}

                {stage === 1 && (
                  <motion.div
                    key="verify"
                    className="flex flex-col items-center justify-center text-center p-6"
                    initial={{ opacity: 0, scale: 0.9 }}
                    animate={{ opacity: 1, scale: 1 }}
                    exit={{ opacity: 0 }}
                    transition={{ duration: 0.4 }}
                  >
                    <div className="relative flex size-20 items-center justify-center rounded-full border border-gold/40 bg-gold/10">
                      <motion.div
                        className="absolute inset-0 rounded-full border-2 border-gold border-t-transparent"
                        animate={{ rotate: 360 }}
                        transition={{ duration: 1.2, repeat: Infinity, ease: "linear" }}
                      />
                      <ShieldCheck className="size-9 text-gold" strokeWidth={1.5} />
                    </div>
                    <p className="mt-5 font-serif text-2xl font-medium text-white">
                      Verifying Membership
                    </p>
                    <p className="mt-1 text-xs uppercase tracking-[0.24em] text-muted">
                      Ceylon Rewards Cloud
                    </p>
                  </motion.div>
                )}

                {stage === 2 && (
                  <motion.div
                    key="ok"
                    className="flex flex-col items-center justify-center text-center p-6"
                    initial={{ opacity: 0, scale: 0.88 }}
                    animate={{ opacity: 1, scale: 1 }}
                    exit={{ opacity: 0 }}
                    transition={{ duration: 0.45, ease: [0.22, 1, 0.36, 1] }}
                  >
                    <div className="flex size-16 items-center justify-center rounded-full bg-gold-gradient shadow-[0_0_30px_rgba(212,175,55,0.6)]">
                      <CheckCircle2 className="size-9 text-black" strokeWidth={2.2} />
                    </div>
                    <p className="mt-4 font-serif text-4xl font-medium text-gold-gradient sm:text-5xl">
                      {c.result}
                    </p>
                    <p className="mt-1.5 text-xs font-semibold uppercase tracking-[0.28em] text-foreground/80">
                      {c.resultLabel}
                    </p>
                    <div className="mt-4 inline-flex items-center gap-1.5 rounded-full border border-gold/30 bg-gold/10 px-3 py-1">
                      <Sparkles className="size-3 text-gold" />
                      <span className="text-[10px] uppercase tracking-widest text-gold-light">
                        {c.resultNote}
                      </span>
                    </div>
                  </motion.div>
                )}
              </AnimatePresence>
            </div>

            {/* Terminal Status Bar */}
            <div className="mt-5 flex items-center justify-between text-xs text-muted">
              <span>Status:</span>
              <span className="font-medium text-gold-light">
                {stage === 0 && "Scanning Pass…"}
                {stage === 1 && "Verifying Credentials…"}
                {stage === 2 && "Privilege Applied Successfully"}
              </span>
            </div>
          </div>
        </Reveal>
      </Container>
    </section>
  );
}
