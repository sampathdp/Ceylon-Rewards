import Image from "next/image";
import Link from "next/link";
import { ArrowUpRight } from "lucide-react";
import type { Category } from "@/lib/data/categories";

type Props = {
  category: Category;
  className?: string;
  sizes?: string;
  index?: number;
};

/**
 * Editorial Luxury Category Tile
 * Features:
 * - Asymmetric crop with cinematic photography
 * - Smooth luxury zoom on hover
 * - Hairline gold border with warm ambient glow
 * - Editorial serif typography and gilded index badge
 */
export function CategoryTile({
  category: c,
  className = "",
  sizes = "(min-width:1024px) 33vw, 100vw",
  index,
}: Props) {
  return (
    <Link
      href={`/categories/${c.slug}`}
      prefetch={false}
      className={`group relative block overflow-hidden rounded-[24px] sm:rounded-[28px] border border-line bg-surface transition-all duration-700 ease-[var(--ease-luxe)] hover:border-gold/50 hover:shadow-[0_25px_60px_-15px_rgba(0,0,0,0.95),0_0_35px_-10px_rgba(212,175,55,0.25)] ${className}`}
    >
      {/* High-Res Photography */}
      <Image
        src={c.image}
        alt={`${c.name} — ${c.tagline}`}
        fill
        sizes={sizes}
        className="object-cover transition-transform duration-[1200ms] ease-[var(--ease-luxe)] group-hover:scale-[1.08] filter brightness-[0.9] contrast-[1.05]"
      />

      {/* Multi-layered cinematic gradient overlays */}
      <div
        aria-hidden="true"
        className="absolute inset-0 bg-gradient-to-t from-black/95 via-black/35 to-black/20 transition-opacity duration-500 group-hover:opacity-90"
      />
      <div
        aria-hidden="true"
        className="absolute inset-0 bg-[radial-gradient(ellipse_at_bottom_left,rgba(212,175,55,0.15),transparent_60%)] opacity-0 transition-opacity duration-700 group-hover:opacity-100"
      />

      {/* Top Bar: Editorial Index + Circular Action Icon */}
      <div className="absolute inset-x-0 top-0 flex items-center justify-between p-5 sm:p-6">
        {index !== undefined && (
          <div className="flex items-center gap-2">
            <span className="font-serif text-sm tracking-widest text-gold-light/90">
              0{index + 1}
            </span>
            <span className="h-px w-4 bg-gold/40" />
          </div>
        )}

        <span className="flex size-10 items-center justify-center rounded-full border border-white/20 bg-black/40 text-foreground backdrop-blur-md transition-all duration-500 group-hover:border-gold group-hover:bg-gold group-hover:text-black group-hover:scale-105">
          <ArrowUpRight
            aria-hidden="true"
            className="size-4 transition-transform duration-500 group-hover:rotate-45"
            strokeWidth={1.75}
          />
        </span>
      </div>

      {/* Bottom Content: Name, Tagline & Description */}
      <div className="absolute inset-x-0 bottom-0 p-5 sm:p-7">
        <p className="text-[10px] font-semibold uppercase tracking-[0.24em] text-gold-light/80">
          Privilege Collection
        </p>
        <h3 className="mt-1 font-serif text-2xl font-medium tracking-tight sm:text-3xl lg:text-[32px] text-foreground group-hover:text-white">
          {c.name}
        </h3>
        <p className="mt-2 text-xs leading-relaxed text-foreground/75 sm:text-sm transition-all duration-500 group-hover:text-foreground/95">
          {c.tagline}
        </p>
      </div>

      {/* 1px Inset Gold Border */}
      <span
        aria-hidden="true"
        className="pointer-events-none absolute inset-0 rounded-[inherit] ring-1 ring-inset ring-gold/10 transition-colors duration-500 group-hover:ring-gold/30"
      />
    </Link>
  );
}
