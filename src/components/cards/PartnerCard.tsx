import Image from "next/image";
import Link from "next/link";
import { ArrowUpRight, MapPin, Sparkles } from "lucide-react";
import { DiscountBadge, Monogram } from "@/components/ui/Badge";
import { getCategory } from "@/lib/data/categories";
import type { Partner } from "@/lib/data/partners";

type Props = {
  partner: Partner;
  variant?: "default" | "tall" | "wide";
  priority?: boolean;
  sizes?: string;
};

export function PartnerCard({
  partner: p,
  variant = "default",
  priority,
  sizes = "(min-width:1024px) 33vw, (min-width:640px) 50vw, 100vw",
}: Props) {
  const cat = getCategory(p.category);
  const ratio =
    variant === "tall"
      ? "aspect-[4/5]"
      : variant === "wide"
      ? "aspect-[16/10]"
      : "aspect-[4/3]";

  return (
    <article className="group relative flex h-full flex-col overflow-hidden rounded-[24px] border border-line bg-[#0b0b0b]/90 backdrop-blur-md transition-all duration-700 ease-[var(--ease-luxe)] hover:-translate-y-1.5 hover:border-gold/50 hover:shadow-[0_25px_60px_-15px_rgba(0,0,0,0.95),0_0_40px_-10px_rgba(212,175,55,0.22)] active:translate-y-0">
      {/* Visual Cover Header */}
      <div className={`relative ${ratio} overflow-hidden`}>
        <Image
          src={p.coverImage}
          alt={`${p.name}, ${cat?.name ?? p.category} in ${p.location}`}
          fill
          priority={priority}
          sizes={sizes}
          className="object-cover transition-transform duration-[1100ms] ease-[var(--ease-luxe)] group-hover:scale-[1.08] filter brightness-[0.92] contrast-[1.04]"
        />

        {/* Cinematic Vignette */}
        <div
          aria-hidden="true"
          className="absolute inset-0 bg-gradient-to-t from-[#0b0b0b] via-black/20 to-black/35"
        />

        {/* Floating Badges */}
        <DiscountBadge value={p.discount} className="absolute right-4 top-4 z-10" />
        <Monogram text={p.logoText} className="absolute bottom-4 left-4 z-10" />

        {p.featured && (
          <div className="absolute left-4 top-4 z-10 flex items-center gap-1 rounded-full border border-gold/40 bg-black/65 px-2.5 py-0.5 backdrop-blur-md">
            <Sparkles className="size-2.5 text-gold" />
            <span className="text-[9px] font-semibold uppercase tracking-[0.2em] text-gold-light">
              Featured
            </span>
          </div>
        )}
      </div>

      {/* Card Body */}
      <div className="flex flex-1 flex-col p-6 sm:p-7">
        <div className="flex items-center justify-between">
          <p className="text-[10px] font-semibold uppercase tracking-[0.26em] text-gold">
            {cat?.name ?? p.category}
          </p>
          <span className="flex items-center gap-1 text-xs text-muted">
            <MapPin aria-hidden="true" className="size-3 text-gold/80" strokeWidth={1.5} />
            {p.location}
          </span>
        </div>

        <h3 className="mt-2.5 font-serif text-2xl font-medium tracking-tight text-foreground transition-colors group-hover:text-white">
          <Link
            href={`/partners/${p.slug}`}
            className="after:absolute after:inset-0 after:content-['']"
          >
            {p.name}
          </Link>
        </h3>

        <p className="mt-3 line-clamp-2 text-xs leading-relaxed text-foreground/70 sm:text-sm">
          {p.description}
        </p>

        {/* Card Footer with Gold Privilege Trigger */}
        <div className="mt-auto pt-6 border-t border-line/60 flex items-center justify-between">
          <span className="text-[11px] font-semibold uppercase tracking-[0.18em] text-gold-light transition-all duration-300 group-hover:text-white">
            View Privilege
          </span>
          <span className="flex size-8 items-center justify-center rounded-full border border-line-strong bg-black/40 text-gold transition-all duration-500 group-hover:border-gold group-hover:bg-gold group-hover:text-black group-hover:rotate-45">
            <ArrowUpRight aria-hidden="true" className="size-3.5" strokeWidth={2} />
          </span>
        </div>
      </div>

      {/* 1px Fine Inset Border */}
      <span
        aria-hidden="true"
        className="pointer-events-none absolute inset-0 rounded-[inherit] ring-1 ring-inset ring-gold/10 transition-colors duration-500 group-hover:ring-gold/30"
      />
    </article>
  );
}
