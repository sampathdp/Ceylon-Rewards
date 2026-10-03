"use client";

import { useEffect } from "react";
import { useMotionValue, useSpring, motion, useReducedMotion } from "motion/react";

export function CursorSpotlight() {
  const reduce = useReducedMotion();
  const mouseX = useMotionValue(-500);
  const mouseY = useMotionValue(-500);

  const springX = useSpring(mouseX, { damping: 28, stiffness: 200 });
  const springY = useSpring(mouseY, { damping: 28, stiffness: 200 });

  useEffect(() => {
    if (reduce) return;

    const handlePointerMove = (e: PointerEvent) => {
      mouseX.set(e.clientX);
      mouseY.set(e.clientY);
    };

    window.addEventListener("pointermove", handlePointerMove, { passive: true });
    return () => window.removeEventListener("pointermove", handlePointerMove);
  }, [mouseX, mouseY, reduce]);

  if (reduce) return null;

  return (
    <motion.div
      aria-hidden="true"
      className="pointer-events-none fixed inset-0 z-30 transition-opacity duration-700"
      style={{
        background: `radial-gradient(650px circle at var(--x, -500px) var(--y, -500px), rgba(212, 175, 55, 0.05), transparent 80%)`,
      }}
      // Update custom properties based on springs
      ref={(el) => {
        if (!el) return;
        const unsubscribeX = springX.on("change", (v) => {
          el.style.setProperty("--x", `${v}px`);
        });
        const unsubscribeY = springY.on("change", (v) => {
          el.style.setProperty("--y", `${v}px`);
        });
        return () => {
          unsubscribeX();
          unsubscribeY();
        };
      }}
    />
  );
}
