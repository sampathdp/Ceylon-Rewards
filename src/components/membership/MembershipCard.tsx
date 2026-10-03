"use client";

import Image from "next/image";
import { useRef, useState } from "react";
import { motion, useMotionValue, useReducedMotion, useSpring, useTransform } from "motion/react";
import { Sparkles, RotateCw, ShieldCheck } from "lucide-react";
import { images } from "@/lib/images";

type Props = {
  side?: "front" | "back";
  className?: string;
  priority?: boolean;
  /** Allow flipping on click/keypress */
  flippable?: boolean;
  showFlipHint?: boolean;
};

/**
 * Ultra-luxury physical Ceylon Rewards membership card
 * Features:
 * - 3D perspective tilt reacting smoothly to pointer
 * - Dynamic metallic gold specular highlight sweep
 * - Micro-etched gold rim and lion watermark
 * - Interactive 3D flip between Front and Back (QR Pass)
 */
export function MembershipCard({
  side = "front",
  className = "",
  priority,
  flippable = true,
  showFlipHint = true,
}: Props) {
  const ref = useRef<HTMLDivElement>(null);
  const reduce = useReducedMotion();
  const [flipped, setFlipped] = useState(side === "back");

  const mx = useMotionValue(0.5);
  const my = useMotionValue(0.5);
  const sx = useSpring(mx, { stiffness: 120, damping: 16 });
  const sy = useSpring(my, { stiffness: 120, damping: 16 });

  // Subtle luxury tilt angles (-10 to +10 deg)
  const rotateY = useTransform(sx, [0, 1], [-12, 12]);
  const rotateX = useTransform(sy, [0, 1], [10, -10]);
  const sheenX = useTransform(sx, [0, 1], ["-40%", "140%"]);
  const sheenY = useTransform(sy, [0, 1], ["-20%", "120%"]);

  const onMove = (e: React.PointerEvent) => {
    if (reduce || !ref.current) return;
    const r = ref.current.getBoundingClientRect();
    mx.set((e.clientX - r.left) / r.width);
    my.set((e.clientY - r.top) / r.height);
  };

  const reset = () => {
    mx.set(0.5);
    my.set(0.5);
  };

  const face =
    "absolute inset-0 overflow-hidden rounded-[20px] sm:rounded-[24px] [backface-visibility:hidden] select-none";

  return (
    <div className={`relative [perspective:1400px] ${className}`}>
      {/* Ambient gold halo behind the card */}
      <div
        aria-hidden="true"
        className="pointer-events-none absolute -inset-6 -z-10 rounded-[40px] bg-gradient-to-tr from-gold/20 via-gold/5 to-transparent blur-3xl transition-opacity duration-700"
      />

      <motion.div
        ref={ref}
        onPointerMove={onMove}
        onPointerLeave={reset}
        style={{
          rotateX: reduce ? 0 : rotateX,
          rotateY: reduce ? 0 : rotateY,
          transformStyle: "preserve-3d",
        }}
        className="relative aspect-[1.586/1] w-full cursor-pointer rounded-[20px] sm:rounded-[24px] shadow-[0_35px_80px_-25px_rgba(0,0,0,0.95),0_0_60px_-15px_rgba(212,175,55,0.22)] transition-shadow duration-500 hover:shadow-[0_45px_100px_-20px_rgba(0,0,0,0.98),0_0_80px_-10px_rgba(212,175,55,0.35)]"
        whileHover={reduce ? undefined : { y: -8, scale: 1.015 }}
        transition={{ duration: 0.4, ease: [0.22, 1, 0.36, 1] }}
        onClick={flippable ? () => setFlipped((f) => !f) : undefined}
      >
        <motion.div
          className="absolute inset-0"
          animate={{ rotateY: flipped ? 180 : 0 }}
          transition={{ duration: 0.75, ease: [0.22, 1, 0.36, 1] }}
          style={{ transformStyle: "preserve-3d" }}
        >
          {/* Card Front: Obsidian matte black + brushed gold typography + Ceylon emblem */}
          <div className={face}>
            <Image
              src={images.brand.cardFront}
              alt="Ceylon Rewards black card front with gold insignia"
              fill
              priority={priority}
              sizes="(min-width:1024px) 580px, 92vw"
              className="object-cover"
            />

            {/* Dynamic Gold Sheen Sweep */}
            {!reduce && (
              <motion.span
                aria-hidden="true"
                style={{ left: sheenX, top: sheenY }}
                className="pointer-events-none absolute -inset-y-10 w-2/5 -skew-x-12 bg-gradient-to-r from-transparent via-white/20 to-transparent mix-blend-overlay"
              />
            )}

            {/* 1px 24k Gold Inset Bevel */}
            <span
              aria-hidden="true"
              className="pointer-events-none absolute inset-0 rounded-[inherit] ring-1 ring-inset ring-gold/40 shadow-[inset_0_1px_1px_rgba(255,255,255,0.2),inset_0_-1px_1px_rgba(0,0,0,0.8)]"
            />

            {/* Corner VIP Badge Indicator */}
            <div className="absolute right-4 top-4 flex items-center gap-1.5 rounded-full border border-gold/40 bg-black/60 px-2.5 py-1 backdrop-blur-md">
              <Sparkles className="size-3 text-gold" />
              <span className="text-[9px] font-semibold uppercase tracking-[0.22em] text-gold-light">
                Black Tier
              </span>
            </div>
          </div>

          {/* Card Back: QR Verification Pass */}
          <div className={`${face} [transform:rotateY(180deg)]`}>
            <Image
              src={images.brand.cardBack}
              alt="Ceylon Rewards card back with instant verification QR code"
              fill
              sizes="(min-width:1024px) 580px, 92vw"
              className="object-cover"
            />

            {!reduce && (
              <motion.span
                aria-hidden="true"
                style={{ left: sheenX }}
                className="pointer-events-none absolute inset-y-0 w-1/3 -skew-x-12 bg-gradient-to-r from-transparent via-white/15 to-transparent mix-blend-overlay"
              />
            )}

            <span
              aria-hidden="true"
              className="pointer-events-none absolute inset-0 rounded-[inherit] ring-1 ring-inset ring-gold/40"
            />

            <div className="absolute left-4 top-4 flex items-center gap-1.5 rounded-full border border-gold/40 bg-black/60 px-2.5 py-1 backdrop-blur-md">
              <ShieldCheck className="size-3 text-gold" />
              <span className="text-[9px] font-semibold uppercase tracking-[0.22em] text-gold-light">
                Digital Pass
              </span>
            </div>
          </div>
        </motion.div>
      </motion.div>

      {/* Tactile Flip Hint */}
      {flippable && showFlipHint && (
        <div className="mt-4 flex items-center justify-center">
          <button
            type="button"
            onClick={() => setFlipped((f) => !f)}
            className="group inline-flex items-center gap-2 rounded-full border border-gold/20 bg-surface/80 px-4 py-1.5 text-xs text-muted backdrop-blur-md transition-all duration-300 hover:border-gold/50 hover:bg-gold/10 hover:text-gold-light"
          >
            <RotateCw className="size-3 text-gold transition-transform duration-500 group-hover:rotate-180" />
            <span className="tracking-widest uppercase text-[10px]">
              {flipped ? "Show Card Front" : "Tap or Click to Flip (QR Pass)"}
            </span>
          </button>
        </div>
      )}
    </div>
  );
}
