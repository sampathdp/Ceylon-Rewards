"use client";

import Image from "next/image";
import { motion, useReducedMotion } from "motion/react";
import { BadgePercent, ShieldCheck } from "lucide-react";
import { images } from "@/lib/images";
import { HeroDestinationChip } from "@/components/sections/HeroBackgroundCarousel";

/** Layered floating membership cards with live destination chip */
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
    <div className="relative mx-auto h-[360px] w-full max-w-[460px] sm:h-[440px]">
      <div
        aria-hidden="true"
        className="pointer-events-none absolute inset-0 -z-10 rounded-full bg-[radial-gradient(circle_at_50%_50%,rgba(212,175,55,0.3),transparent_65%)] blur-3xl"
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

      {/* Back card */}
      <motion.div {...float(10, 7, 0.6)} className="absolute right-0 top-0 w-[78%] rotate-[9deg]">
        <div className="relative aspect-[1.586/1] overflow-hidden rounded-2xl border border-gold/30 opacity-90 shadow-[0_40px_80px_-20px_rgba(0,0,0,0.9)]">
          <Image src={images.brand.cardBack} alt="" fill sizes="360px" className="object-cover" />
        </div>
      </motion.div>

      {/* Front card */}
      <motion.div {...float(-12, 6)} className="absolute bottom-10 left-0 w-[82%] -rotate-[7deg]">
        <div className="relative aspect-[1.586/1] overflow-hidden rounded-2xl border border-gold/50 shadow-[0_50px_90px_-20px_rgba(0,0,0,0.95),0_0_60px_-15px_rgba(212,175,55,0.45)]">
          <Image
            src={images.brand.cardFront}
            alt="Ceylon Rewards membership card"
            fill
            priority
            sizes="380px"
            className="object-cover"
          />
          <div
            aria-hidden="true"
            className="absolute -inset-y-6 left-0 w-1/3 -skew-x-12 bg-gradient-to-r from-transparent via-white/15 to-transparent"
          />
        </div>
      </motion.div>

      {/* Floating badges */}
      <motion.div
        {...float(8, 5, 1)}
        className="absolute left-2 top-6 flex items-center gap-2 rounded-full border border-gold/40 bg-black/60 py-1.5 pl-2 pr-4 backdrop-blur-xl sm:left-[-16px]"
      >
        <span className="flex size-7 items-center justify-center rounded-full bg-gold/20 text-gold-light">
          <BadgePercent className="size-4" />
        </span>
        <span className="text-xs font-semibold text-white">10–25% off</span>
      </motion.div>

      <motion.div
        {...float(-8, 5.5, 0.3)}
        className="absolute right-2 top-[44%] flex items-center gap-2 rounded-full border border-gold/40 bg-black/60 py-1.5 pl-2 pr-4 backdrop-blur-xl sm:right-[-12px]"
      >
        <span className="flex size-7 items-center justify-center rounded-full bg-emerald-400/15 text-emerald-300">
          <ShieldCheck className="size-4" />
        </span>
        <span className="text-xs font-semibold text-white">QR verified</span>
      </motion.div>

      <HeroDestinationChip className="absolute -bottom-2 right-0 w-[62%] max-w-[260px]" />
    </div>
  );
}
