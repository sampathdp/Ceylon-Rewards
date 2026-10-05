import type { ReactNode } from "react";
import { Sparkles } from "lucide-react";

/** The member benefit pill. `label` is the ready-made text, e.g. "15% privilege". */
export function DiscountBadge({ label, className = "" }: { label: string; className?: string }) {
  return (
    <span
      className={`inline-flex items-center gap-1 rounded-full bg-gold-gradient px-3.5 py-1 text-[11px] font-bold uppercase tracking-[0.16em] text-[#0a0a0a] shadow-[0_4px_20px_-3px_rgba(212,175,55,0.5)] ring-1 ring-white/30 backdrop-blur-md ${className}`}
    >
      <Sparkles className="size-2.5 fill-black/60 stroke-black/60" />
      <span>{label}</span>
    </span>
  );
}

export function Pill({ children, className = "" }: { children: ReactNode; className?: string }) {
  return (
    <span
      className={`inline-flex items-center rounded-full border border-gold/25 bg-black/40 px-3.5 py-1 text-[10px] font-semibold uppercase tracking-[0.22em] text-gold-light/90 backdrop-blur-md ${className}`}
    >
      {children}
    </span>
  );
}

export function Monogram({ text, className = "" }: { text: string; className?: string }) {
  return (
    <span
      aria-hidden="true"
      className={`flex size-11 items-center justify-center rounded-full border border-gold/40 bg-[#0a0a0a]/85 font-serif text-sm font-semibold tracking-wider text-gold-light shadow-[0_4px_15px_rgba(0,0,0,0.8),inset_0_1px_1px_rgba(255,255,255,0.2)] backdrop-blur-md ring-1 ring-inset ring-gold/20 ${className}`}
    >
      {text}
    </span>
  );
}
