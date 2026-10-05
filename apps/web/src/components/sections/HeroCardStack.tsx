"use client";

import { motion, useReducedMotion } from "motion/react";
import { BadgePercent, ShieldCheck } from "lucide-react";
import { ThreeCardCanvas } from "@/components/3d/ThreeCardCanvas";
import { HeroDestinationChip } from "@/components/sections/HeroBackgroundCarousel";

/** 3D Interactive Three.js Membership Card Stack with Live Destination Chip */
export function HeroCardStack() {
  const reduce = useReducedMotion();
  const float = (dy: number, duration: number, delay = 0) =>
    reduce
      ? {}
      : {
          animate: { y: [0, dy, 0] },
          transition: { duration, delay, repeat: Infinity, ease: "easeInOut" as const },
        };

  return (
    <div className="relative mx-auto w-full max-w-[480px]">
      <div
        aria-hidden="true"
        className="pointer-events-none absolute inset-0 -z-10 rounded-full bg-[radial-gradient(circle_at_50%_50%,rgba(212,175,55,0.35),transparent_65%)] blur-3xl"
      />

      {/* Concentric gold rings */}
      <div
        aria-hidden="true"
        className="pointer-events-none absolute left-1/2 top-1/2 -z-10 size-[120%] -translate-x-1/2 -translate-y-1/2 rounded-full border border-gold/20"
      />
      <div
        aria-hidden="true"
        className="pointer-events-none absolute left-1/2 top-1/2 -z-10 size-[90%] -translate-x-1/2 -translate-y-1/2 rounded-full border border-gold/30"
      />

      {/* 3D Three.js Interactive Card Canvas */}
      <div className="relative z-10 py-4">
        <ThreeCardCanvas
          holderName="HONOURED MEMBER"
          tierLabel="SIGNATURE BLACK"
          membershipNo="CR · 2026 · VIP · 8842"
          showFlipHint={true}
          className="w-full drop-shadow-[0_40px_80px_rgba(0,0,0,0.95)]"
        />
      </div>

      {/* Floating badges */}
      <motion.div
        {...float(8, 5, 1)}
        className="absolute left-2 top-2 z-20 flex items-center gap-2 rounded-full border border-gold/40 bg-black/70 py-1.5 pl-2 pr-4 backdrop-blur-xl sm:left-[-16px]"
      >
        <span className="flex size-7 items-center justify-center rounded-full bg-gold/20 text-gold-light">
          <BadgePercent className="size-4" />
        </span>
        <span className="text-xs font-semibold text-white">Member privileges</span>
      </motion.div>

      <motion.div
        {...float(-8, 5.5, 0.3)}
        className="absolute right-2 top-[52%] z-20 flex items-center gap-2 rounded-full border border-gold/40 bg-black/70 py-1.5 pl-2 pr-4 backdrop-blur-xl sm:right-[-12px]"
      >
        <span className="flex size-7 items-center justify-center rounded-full bg-emerald-400/15 text-emerald-300">
          <ShieldCheck className="size-4" />
        </span>
        <span className="text-xs font-semibold text-white">QR verified</span>
      </motion.div>

      <HeroDestinationChip className="absolute -bottom-4 right-0 z-20 w-[62%] max-w-[260px]" />
    </div>
  );
}
