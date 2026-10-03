"use client";

import { useEffect, useRef } from "react";

interface Particle {
  x: number;
  y: number;
  size: number;
  speedX: number;
  speedY: number;
  opacity: number;
  targetOpacity: number;
  fadeSpeed: number;
  color: string;
  twinklePhase: number;
  twinkleSpeed: number;
}

interface LuxuryParticlesProps {
  className?: string;
  quantity?: number;
  staticity?: number;
  ease?: number;
  colorTheme?: "gold" | "ambient";
}

const GOLD_PALETTE = [
  "rgba(212, 175, 55, ",  // Warm champagne gold
  "rgba(232, 213, 168, ",  // Light ivory gold
  "rgba(245, 230, 195, ",  // Pale starlight
  "rgba(180, 145, 80, ",   // Deep rich gold
];

export function LuxuryParticles({
  className = "",
  quantity = 50,
  colorTheme = "gold",
}: LuxuryParticlesProps) {
  const canvasRef = useRef<HTMLCanvasElement | null>(null);

  useEffect(() => {
    const canvas = canvasRef.current;
    if (!canvas) return;

    // Check prefers-reduced-motion
    const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (prefersReducedMotion) return;

    const ctx = canvas.getContext("2d", { alpha: true });
    if (!ctx) return;

    let animationFrameId: number;
    let width = 0;
    let height = 0;
    const mouse = { x: -1000, y: -1000, active: false };

    const resize = () => {
      if (!canvas) return;
      const rect = canvas.getBoundingClientRect();
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      width = rect.width;
      height = rect.height;
      canvas.width = width * dpr;
      canvas.height = height * dpr;
      ctx.scale(dpr, dpr);
    };

    resize();
    const ro = new ResizeObserver(() => resize());
    ro.observe(canvas);

    // Initialize particles
    const particles: Particle[] = [];
    const count = Math.min(quantity, Math.max(25, Math.floor((width * height) / 25000)));

    for (let i = 0; i < count; i++) {
      const baseColor = GOLD_PALETTE[Math.floor(Math.random() * GOLD_PALETTE.length)];
      particles.push({
        x: Math.random() * width,
        y: Math.random() * height,
        size: Math.random() * 2.2 + 0.8,
        speedX: (Math.random() - 0.5) * 0.25,
        speedY: -(Math.random() * 0.45 + 0.15), // Gentle upward drift
        opacity: Math.random() * 0.6 + 0.2,
        targetOpacity: Math.random() * 0.7 + 0.3,
        fadeSpeed: Math.random() * 0.01 + 0.003,
        color: baseColor,
        twinklePhase: Math.random() * Math.PI * 2,
        twinkleSpeed: Math.random() * 0.02 + 0.008,
      });
    }

    const onPointerMove = (e: PointerEvent) => {
      const rect = canvas.getBoundingClientRect();
      mouse.x = e.clientX - rect.left;
      mouse.y = e.clientY - rect.top;
      mouse.active = true;
    };

    const onPointerLeave = () => {
      mouse.active = false;
    };

    window.addEventListener("pointermove", onPointerMove, { passive: true });
    document.addEventListener("pointerleave", onPointerLeave);

    let isVisible = true;
    const observer = new IntersectionObserver(([entry]) => {
      isVisible = entry.isIntersecting;
    });
    observer.observe(canvas);

    let lastTime = performance.now();

    const render = (now: number) => {
      animationFrameId = requestAnimationFrame(render);
      if (!isVisible || document.hidden) return;

      const dt = Math.min((now - lastTime) / 16.66, 2.5);
      lastTime = now;

      ctx.clearRect(0, 0, width, height);

      for (let i = 0; i < particles.length; i++) {
        const p = particles[i];

        // Motion update
        p.x += p.speedX * dt;
        p.y += p.speedY * dt;

        // Twinkle update
        p.twinklePhase += p.twinkleSpeed * dt;
        const currentOpacity = Math.max(
          0.05,
          p.opacity + Math.sin(p.twinklePhase) * 0.28
        );

        // Subtle mouse interaction (soft push away)
        if (mouse.active) {
          const dx = p.x - mouse.x;
          const dy = p.y - mouse.y;
          const distSq = dx * dx + dy * dy;
          const maxDist = 140;
          if (distSq < maxDist * maxDist && distSq > 1) {
            const dist = Math.sqrt(distSq);
            const force = (1 - dist / maxDist) * 0.8;
            p.x += (dx / dist) * force * dt;
            p.y += (dy / dist) * force * dt;
          }
        }

        // Boundary wrapping
        if (p.y < -10) {
          p.y = height + 10;
          p.x = Math.random() * width;
        } else if (p.y > height + 10) {
          p.y = -10;
        }
        if (p.x < -10) p.x = width + 10;
        else if (p.x > width + 10) p.x = -10;

        // Draw particle with luxury radial glow
        const rad = p.size;
        ctx.beginPath();
        ctx.arc(p.x, p.y, rad, 0, Math.PI * 2);
        ctx.fillStyle = `${p.color}${Math.min(1, currentOpacity)})`;
        ctx.fill();

        // Extra soft halo for larger particles
        if (p.size > 1.8) {
          ctx.beginPath();
          ctx.arc(p.x, p.y, rad * 3, 0, Math.PI * 2);
          ctx.fillStyle = `${p.color}${(currentOpacity * 0.18).toFixed(3)})`;
          ctx.fill();
        }
      }
    };

    animationFrameId = requestAnimationFrame(render);

    return () => {
      cancelAnimationFrame(animationFrameId);
      ro.disconnect();
      observer.disconnect();
      window.removeEventListener("pointermove", onPointerMove);
      document.removeEventListener("pointerleave", onPointerLeave);
    };
  }, [quantity, colorTheme]);

  return (
    <canvas
      ref={canvasRef}
      aria-hidden="true"
      className={`pointer-events-none absolute inset-0 size-full ${className}`}
    />
  );
}
