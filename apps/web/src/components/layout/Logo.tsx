import Link from "next/link";
import Image from "next/image";

export function Logo({
  compact = false,
  showText = true,
}: {
  compact?: boolean;
  showText?: boolean;
}) {
  return (
    <Link
      href="/"
      aria-label="Ceylon Rewards home"
      className="group inline-flex items-center gap-2.5 sm:gap-3 leading-none transition-transform duration-300 hover:scale-[1.02]"
    >
      {/* Official Ceylon Rewards Golden Lion Logo */}
      <div
        className={`relative flex items-center justify-center shrink-0 rounded-full border border-gold/40 bg-gradient-to-br from-gold/20 via-black/40 to-transparent shadow-[0_0_15px_rgba(212,175,55,0.25)] transition-all duration-500 group-hover:border-gold group-hover:shadow-[0_0_24px_rgba(212,175,55,0.5)] ${
          compact ? "size-9 sm:size-10" : "size-11 sm:size-12"
        }`}
      >
        <Image
          src="/brand/rewards-logo.png"
          alt="Ceylon Rewards Logo"
          width={compact ? 34 : 42}
          height={compact ? 34 : 42}
          priority
          className="size-[85%] object-contain drop-shadow-[0_2px_8px_rgba(212,175,55,0.5)] transition-transform duration-300 group-hover:scale-110"
        />
      </div>

      {showText && (
        <div className="flex flex-col">
          <span
            className={`font-cinzel font-bold tracking-[0.25em] text-gold-gradient transition-all duration-500 ${
              compact ? "text-base sm:text-lg" : "text-lg sm:text-xl"
            }`}
          >
            CEYLON
          </span>
          <span className="mt-0.5 flex items-center gap-1.5 font-cinzel text-[8.5px] font-semibold uppercase tracking-[0.45em] text-foreground/80 sm:text-[9.5px]">
            <span
              aria-hidden="true"
              className="h-px w-2.5 bg-gold/70 transition-all duration-500 group-hover:w-5 group-hover:bg-gold"
            />
            REWARDS
          </span>
        </div>
      )}
    </Link>
  );
}
