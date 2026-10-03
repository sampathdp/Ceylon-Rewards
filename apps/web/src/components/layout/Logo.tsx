import Link from "next/link";

export function Logo({ compact = false }: { compact?: boolean }) {
  return (
    <Link
      href="/"
      aria-label="Ceylon Rewards home"
      className="group inline-flex items-center gap-3 leading-none transition-transform duration-300 hover:scale-[1.02]"
    >
      {/* Prestige Gold Lion / Emblem Icon */}
      <span
        aria-hidden="true"
        className={`flex items-center justify-center rounded-full border border-gold/40 bg-gradient-to-br from-gold/20 via-transparent to-transparent text-gold shadow-[0_0_15px_rgba(212,175,55,0.25)] transition-all duration-500 group-hover:border-gold group-hover:shadow-[0_0_22px_rgba(212,175,55,0.45)] ${
          compact ? "size-8" : "size-10"
        }`}
      >
        <svg
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          strokeWidth="1.6"
          strokeLinecap="round"
          strokeLinejoin="round"
          className={compact ? "size-4 text-gold-light" : "size-5 text-gold-light"}
        >
          <path d="M12 2L15 8L21 9L17 14L18 20L12 17L6 20L7 14L3 9L9 8L12 2Z" />
        </svg>
      </span>

      <div className="flex flex-col">
        <span
          className={`font-serif font-medium tracking-[0.32em] text-gold-gradient transition-all duration-500 ${
            compact ? "text-lg" : "text-xl sm:text-2xl"
          }`}
        >
          CEYLON
        </span>
        <span className="mt-1 flex items-center gap-1.5 text-[8.5px] font-semibold uppercase tracking-[0.55em] text-foreground/80 sm:text-[9.5px]">
          <span
            aria-hidden="true"
            className="h-px w-2.5 bg-gold/60 transition-all duration-500 group-hover:w-5 group-hover:bg-gold"
          />
          REWARDS
        </span>
      </div>
    </Link>
  );
}
