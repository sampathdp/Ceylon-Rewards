"use client";

import Image from "next/image";
import { useEffect, useRef, useState } from "react";
import {
  motion,
  useMotionValue,
  useSpring,
  useTransform,
  useReducedMotion,
  AnimatePresence,
} from "motion/react";
import {
  Coffee,
  Scissors,
  UtensilsCrossed,
  Sparkles,
  Wifi,
  Battery,
  QrCode,
  CreditCard,
  Radio,
  CheckCircle2,
  RotateCw,
  Award,
} from "lucide-react";
import { images } from "@/lib/images";

const TARGET_SAVED = 18450;

const recentSavings = [
  { icon: UtensilsCrossed, place: "The Gallery Café", note: "VIP Table & 20% off", saved: 1420 },
  { icon: Coffee, place: "Cinnamon & Co.", note: "Artisan Brews 10% off", saved: 340 },
  { icon: Scissors, place: "Maison Ivory Salon", note: "Spa Package 15% off", saved: 850 },
];

/** Deterministic QR-like pattern so server and client render identically. */
function qrCells() {
  const n = 21;
  const cells: boolean[] = [];
  let seed = 7;
  for (let y = 0; y < n; y++) {
    for (let x = 0; x < n; x++) {
      const finder = (x < 7 && y < 7) || (x >= n - 7 && y < 7) || (x < 7 && y >= n - 7);
      if (finder) {
        const fx = x < 7 ? x : x - (n - 7);
        const fy = y < 7 ? y : y - (n - 7);
        const edge = fx === 0 || fx === 6 || fy === 0 || fy === 6;
        const core = fx >= 2 && fx <= 4 && fy >= 2 && fy <= 4;
        cells.push(edge || core);
      } else {
        seed = (seed * 1103515245 + 12345) & 0x7fffffff;
        cells.push(seed % 5 < 2);
      }
    }
  }
  return { n, cells };
}

const qr = qrCells();

function useCountUp(target: number, duration = 2200) {
  const reduce = useReducedMotion();
  const [value, setValue] = useState(0);
  const raf = useRef(0);

  useEffect(() => {
    if (reduce) return;
    const start = performance.now();
    const tick = (now: number) => {
      const t = Math.min((now - start) / duration, 1);
      setValue(Math.round(target * (1 - Math.pow(1 - t, 4))));
      if (t < 1) raf.current = requestAnimationFrame(tick);
    };
    raf.current = requestAnimationFrame(tick);
    return () => cancelAnimationFrame(raf.current);
  }, [target, duration, reduce]);

  return reduce ? target : value;
}

export function HeroWallet() {
  const saved = useCountUp(TARGET_SAVED);
  const [activeTab, setActiveTab] = useState<"card" | "qr" | "savings">("card");
  const [cardFlipped, setCardFlipped] = useState(false);
  const reduce = useReducedMotion();

  // Subtle 3D mouse parallax on the flagship phone chassis
  const phoneRef = useRef<HTMLDivElement>(null);
  const mx = useMotionValue(0.5);
  const my = useMotionValue(0.5);
  const sx = useSpring(mx, { stiffness: 100, damping: 18 });
  const sy = useSpring(my, { stiffness: 100, damping: 18 });

  const rotateY = useTransform(sx, [0, 1], [-7, 7]);
  const rotateX = useTransform(sy, [0, 1], [6, -6]);

  const onPointerMove = (e: React.PointerEvent) => {
    if (reduce || !phoneRef.current) return;
    const rect = phoneRef.current.getBoundingClientRect();
    mx.set((e.clientX - rect.left) / rect.width);
    my.set((e.clientY - rect.top) / rect.height);
  };

  const onPointerLeave = () => {
    mx.set(0.5);
    my.set(0.5);
  };

  return (
    <div className="relative mx-auto w-full max-w-[380px] select-none [perspective:1400px]">
      {/* Radiant ambient gold aura halo behind the phone */}
      <div
        aria-hidden="true"
        className="pointer-events-none absolute -inset-16 -z-10 rounded-full bg-[radial-gradient(circle_at_50%_45%,rgba(212,175,55,0.38),transparent_65%)] blur-3xl"
      />

      {/* FLAGSHIP SMARTPHONE FRAME (Titanium Chassis + Curved Bezel + Glass Specular Highlight) */}
      <motion.div
        ref={phoneRef}
        onPointerMove={onPointerMove}
        onPointerLeave={onPointerLeave}
        style={{
          rotateX: reduce ? 0 : rotateX,
          rotateY: reduce ? 0 : rotateY,
          transformStyle: "preserve-3d",
        }}
        className="relative mx-auto w-[310px] sm:w-[330px] rounded-[52px] p-[10px] bg-gradient-to-b from-[#3a3224] via-[#1a1612] to-[#0d0b09] shadow-[0_45px_100px_-20px_rgba(0,0,0,0.98),0_0_60px_-15px_rgba(212,175,55,0.3)] ring-1 ring-gold/40 transition-shadow duration-500 hover:shadow-[0_55px_120px_-20px_rgba(0,0,0,1),0_0_80px_-10px_rgba(212,175,55,0.45)]"
      >
        {/* Hardware Side Buttons */}
        <div
          aria-hidden="true"
          className="absolute -left-[13px] top-[105px] h-9 w-[3px] rounded-l-sm bg-[#524535]"
        />
        <div
          aria-hidden="true"
          className="absolute -left-[13px] top-[155px] h-12 w-[3px] rounded-l-sm bg-[#524535]"
        />
        <div
          aria-hidden="true"
          className="absolute -right-[13px] top-[135px] h-16 w-[3px] rounded-r-sm bg-[#524535]"
        />

        {/* Inner Phone Screen Container */}
        <div className="relative overflow-hidden rounded-[44px] bg-[#050505] border border-white/10 text-foreground">
          {/* Glass Specular Reflection Highlight */}
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -inset-y-10 -left-1/2 z-20 w-full -skew-x-12 bg-gradient-to-r from-transparent via-white/[0.04] to-transparent"
          />

          {/* iOS Status Bar */}
          <div className="relative z-30 flex items-center justify-between px-6 pt-3 text-[11px] font-semibold text-foreground/85">
            <span>9:41</span>

            {/* Dynamic Island with Live Status Glow */}
            <div className="flex h-5 items-center gap-1.5 rounded-full bg-black px-2.5 py-0.5 border border-white/10 shadow-inner">
              <span className="size-2 rounded-full bg-black border border-white/20" />
              <span className="size-1 rounded-full bg-gold animate-ping" />
              <span className="text-[9px] font-medium tracking-wider text-gold-light">
                CEYLON VIP
              </span>
            </div>

            <div className="flex items-center gap-1.5 text-foreground/80">
              <Wifi className="size-3" />
              <Battery className="size-3.5 text-gold-light" />
            </div>
          </div>

          {/* Mobile App Header: Member Identity & View Switcher */}
          <div className="px-5 pt-3">
            <div className="flex items-center justify-between">
              <div>
                <p className="text-[10px] uppercase tracking-[0.25em] text-muted">Private Access</p>
                <h3 className="font-serif text-lg font-normal tracking-tight text-white">
                  Ceylon Black Pass
                </h3>
              </div>
              <div className="flex items-center gap-1 rounded-full border border-gold/30 bg-gold/10 px-2.5 py-1 text-[10px] font-medium text-gold-light">
                <Award className="size-3 text-gold" />
                <span>Founding Tier</span>
              </div>
            </div>

            {/* In-App Tab Switcher */}
            <div className="mt-3.5 grid grid-cols-3 rounded-xl border border-line/60 bg-black/60 p-0.5 backdrop-blur-md">
              <button
                type="button"
                onClick={() => {
                  setActiveTab("card");
                  setCardFlipped(false);
                }}
                className={`flex items-center justify-center gap-1 rounded-lg py-1.5 text-[11px] font-medium transition-all ${
                  activeTab === "card"
                    ? "bg-gold/20 text-gold-light shadow-sm border border-gold/30"
                    : "text-muted hover:text-foreground"
                }`}
              >
                <CreditCard className="size-3" />
                <span>Card</span>
              </button>
              <button
                type="button"
                onClick={() => {
                  setActiveTab("qr");
                  setCardFlipped(true);
                }}
                className={`flex items-center justify-center gap-1 rounded-lg py-1.5 text-[11px] font-medium transition-all ${
                  activeTab === "qr"
                    ? "bg-gold/20 text-gold-light shadow-sm border border-gold/30"
                    : "text-muted hover:text-foreground"
                }`}
              >
                <QrCode className="size-3" />
                <span>QR Pass</span>
              </button>
              <button
                type="button"
                onClick={() => setActiveTab("savings")}
                className={`flex items-center justify-center gap-1 rounded-lg py-1.5 text-[11px] font-medium transition-all ${
                  activeTab === "savings"
                    ? "bg-gold/20 text-gold-light shadow-sm border border-gold/30"
                    : "text-muted hover:text-foreground"
                }`}
              >
                <Sparkles className="size-3" />
                <span>Perks</span>
              </button>
            </div>
          </div>

          {/* Interactive Screen Body */}
          <div className="p-5 pt-3">
            <AnimatePresence mode="wait">
              {/* TAB 1: DIGITAL CARD VIEW */}
              {activeTab === "card" && (
                <motion.div
                  key="card-view"
                  initial={{ opacity: 0, scale: 0.96 }}
                  animate={{ opacity: 1, scale: 1 }}
                  exit={{ opacity: 0, scale: 0.96 }}
                  transition={{ duration: 0.25 }}
                  className="space-y-3.5"
                >
                  {/* The Black Marble & Gold Lion Card */}
                  <div
                    onClick={() => setCardFlipped((f) => !f)}
                    className="group relative aspect-[1.586/1] w-full cursor-pointer overflow-hidden rounded-2xl border border-gold/40 shadow-[0_20px_40px_-15px_rgba(0,0,0,0.9),0_0_30px_-10px_rgba(212,175,55,0.3)] transition-transform duration-300 hover:scale-[1.02]"
                  >
                    <Image
                      src={cardFlipped ? images.brand.cardBack : images.brand.cardFront}
                      alt="Ceylon Rewards Black Card"
                      fill
                      sizes="300px"
                      className="object-cover transition-opacity duration-300"
                    />

                    {/* Dynamic metallic sheen highlight */}
                    <div
                      aria-hidden="true"
                      className="pointer-events-none absolute -inset-y-6 left-0 w-1/3 -skew-x-12 bg-gradient-to-r from-transparent via-white/20 to-transparent mix-blend-overlay transition-transform duration-1000 group-hover:translate-x-60"
                    />

                    {/* Card Overlay Details */}
                    <div className="absolute inset-0 flex flex-col justify-between p-3.5 pointer-events-none">
                      <div className="flex items-center justify-between">
                        <span className="font-serif text-[11px] tracking-wider text-gold-light/90">
                          CEYLON REWARDS
                        </span>
                        <Radio className="size-3.5 text-gold animate-pulse" />
                      </div>

                      <div className="flex items-end justify-between">
                        <div>
                          <p className="text-[8px] uppercase tracking-widest text-muted">
                            Member ID
                          </p>
                          <p className="font-mono text-[10px] tracking-wider text-white">
                            CR-8842 0192
                          </p>
                        </div>
                        <span className="flex items-center gap-1 rounded-full border border-gold/30 bg-black/60 px-2 py-0.5 text-[8px] font-semibold uppercase tracking-wider text-gold-light">
                          <RotateCw className="size-2.5" /> Tap to Flip
                        </span>
                      </div>
                    </div>
                  </div>

                  {/* In-Mobile Live Privilege Banner */}
                  <div className="flex items-center justify-between rounded-xl border border-gold/30 bg-gold/10 px-3 py-2 backdrop-blur-md">
                    <div className="flex items-center gap-2">
                      <span className="flex size-6 shrink-0 items-center justify-center rounded-lg bg-gold/20 text-gold-light">
                        <Sparkles className="size-3 text-gold-light" />
                      </span>
                      <div>
                        <p className="text-[10px] font-semibold text-white">
                          Privileges Active &bull;{" "}
                          <span className="text-gold-light">10–25% Off</span>
                        </p>
                        <p className="text-[9px] text-muted">Instant discounts at 500+ locations</p>
                      </div>
                    </div>
                    <span className="size-2 rounded-full bg-emerald-400 animate-pulse" />
                  </div>

                  {/* Contactless NFC Terminal Banner */}
                  <div className="flex items-center justify-between rounded-xl border border-gold/25 bg-white/[0.03] p-2.5 backdrop-blur-md">
                    <div className="flex items-center gap-2">
                      <span className="relative flex size-6 shrink-0 items-center justify-center rounded-lg bg-gold/15 text-gold-light border border-gold/20">
                        <Radio className="size-3 animate-pulse text-gold" />
                      </span>
                      <div>
                        <p className="text-[11px] font-semibold text-white">
                          Contactless Tap Ready
                        </p>
                        <p className="text-[9px] text-muted">Hold near partner terminal</p>
                      </div>
                    </div>
                    <span className="rounded-full bg-emerald-500/20 px-2 py-0.5 text-[9px] font-semibold text-emerald-400">
                      Active
                    </span>
                  </div>

                  {/* Savings Quick Bar */}
                  <div className="rounded-xl border border-line/60 bg-[#0b0b0b]/90 p-2.5">
                    <div className="flex items-center justify-between text-xs">
                      <span className="text-muted">Total Saved (2026)</span>
                      <span className="font-serif text-sm font-semibold text-gold-gradient">
                        Rs. {saved.toLocaleString("en-LK")}
                      </span>
                    </div>
                    <div className="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-line/80">
                      <div className="h-full w-[74%] rounded-full bg-gradient-to-r from-gold via-gold-light to-gold" />
                    </div>
                    <p className="mt-1 text-[8.5px] text-muted text-right">
                      Platinum VIP Tier &bull; 74% to Diamond
                    </p>
                  </div>
                </motion.div>
              )}

              {/* TAB 2: INSTANT QR PASS */}
              {activeTab === "qr" && (
                <motion.div
                  key="qr-view"
                  initial={{ opacity: 0, scale: 0.96 }}
                  animate={{ opacity: 1, scale: 1 }}
                  exit={{ opacity: 0, scale: 0.96 }}
                  transition={{ duration: 0.25 }}
                  className="space-y-3 rounded-2xl border border-gold/30 bg-gradient-to-b from-[#14100c] to-[#0a0806] p-4 text-center"
                >
                  <div className="flex items-center justify-center gap-1.5 text-xs font-semibold text-gold-light">
                    <CheckCircle2 className="size-4 text-gold" />
                    <span>Instant Member Verification</span>
                  </div>

                  {/* High Contrast Luxury QR Box */}
                  <div className="relative mx-auto size-40 rounded-xl bg-gradient-to-br from-[#f8f4ec] to-[#e8d9ba] p-2.5 shadow-[0_10px_30px_-10px_rgba(212,175,55,0.5)]">
                    <svg
                      viewBox={`0 0 ${qr.n} ${qr.n}`}
                      className="size-full"
                      shapeRendering="crispEdges"
                      aria-hidden="true"
                    >
                      {qr.cells.map((on, i) =>
                        on ? (
                          <rect
                            key={i}
                            x={i % qr.n}
                            y={Math.floor(i / qr.n)}
                            width="1"
                            height="1"
                            fill="#0d0b09"
                          />
                        ) : null,
                      )}
                    </svg>
                  </div>

                  <div>
                    <p className="font-mono text-xs tracking-widest text-gold-light">
                      CR-9402-8812
                    </p>
                    <p className="mt-0.5 text-[10px] text-muted">
                      Show at counter for instant 10–25% off
                    </p>
                  </div>

                  <div className="inline-flex items-center gap-1.5 rounded-full border border-line bg-black/50 px-3 py-1 text-[10px] text-muted">
                    <span className="size-1.5 rounded-full bg-gold animate-ping" />
                    <span>Auto-refreshing in 42s</span>
                  </div>
                </motion.div>
              )}

              {/* TAB 3: LIVE RECENT SAVINGS ACTIVITY */}
              {activeTab === "savings" && (
                <motion.div
                  key="savings-view"
                  initial={{ opacity: 0, scale: 0.96 }}
                  animate={{ opacity: 1, scale: 1 }}
                  exit={{ opacity: 0, scale: 0.96 }}
                  transition={{ duration: 0.25 }}
                  className="space-y-2.5"
                >
                  <div className="rounded-xl border border-gold/30 bg-gold/10 p-3 text-center">
                    <p className="text-[10px] uppercase tracking-widest text-muted">
                      Annual Member Savings
                    </p>
                    <p className="font-serif text-3xl font-medium text-gold-gradient">
                      <span className="text-xl align-top">Rs.</span> {saved.toLocaleString("en-LK")}
                    </p>
                  </div>

                  <p className="text-[10px] font-semibold uppercase tracking-wider text-muted px-1">
                    Recent Partner Privileges
                  </p>

                  <ul className="space-y-1.5">
                    {recentSavings.map(({ icon: Icon, place, note, saved: s }) => (
                      <li
                        key={place}
                        className="flex items-center justify-between rounded-xl border border-line/60 bg-[#0b0b0b]/90 p-2.5 transition-colors hover:border-gold/40"
                      >
                        <div className="flex items-center gap-2.5">
                          <span className="flex size-7 items-center justify-center rounded-lg bg-gold/10 text-gold border border-gold/20">
                            <Icon className="size-3.5" />
                          </span>
                          <div className="text-left">
                            <p className="text-xs font-semibold text-white">{place}</p>
                            <p className="text-[9px] text-muted">{note}</p>
                          </div>
                        </div>
                        <span className="font-serif text-xs font-semibold text-gold-light">
                          − Rs. {s.toLocaleString("en-LK")}
                        </span>
                      </li>
                    ))}
                  </ul>
                </motion.div>
              )}
            </AnimatePresence>
          </div>

          {/* Home Indicator Bar */}
          <div className="pb-2 pt-1 flex justify-center">
            <span className="h-1 w-28 rounded-full bg-white/20" />
          </div>
        </div>
      </motion.div>
    </div>
  );
}
