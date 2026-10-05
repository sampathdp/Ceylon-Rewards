import Image from "next/image";
import Link from "next/link";
import { ArrowRight } from "lucide-react";
import { DiscountBadge, Monogram } from "@/components/ui/Badge";
import { initials, type OfferCard as Offer } from "@/lib/data/partners";

/** One running offer: partner photograph, the benefit, and a link to the partner's page. */
export function OfferCard({
  offer: o,
  sizes = "(min-width:768px) 20vw, 40vw",
}: {
  offer: Offer;
  sizes?: string;
}) {
  return (
    <article className="group relative flex h-full overflow-hidden rounded-3xl border border-line bg-surface transition-all duration-500 hover:border-line-strong hover:shadow-[0_30px_60px_-30px_rgba(0,0,0,0.9)]">
      <div className="relative w-2/5 shrink-0 overflow-hidden">
        <Image
          src={o.coverImage}
          alt={o.coverAlt}
          fill
          sizes={sizes}
          className="object-cover transition-transform duration-[900ms] group-hover:scale-105"
        />
        <Monogram text={initials(o.partnerName)} className="absolute bottom-3 left-3" />
      </div>
      <div className="flex flex-1 flex-col p-6">
        {o.privilege && <DiscountBadge label={o.privilege.badge} className="self-start" />}
        <p className="mt-4 text-[11px] font-semibold uppercase tracking-[0.24em] text-gold">
          {o.categoryName} · {o.partnerName}
        </p>
        <h3 className="mt-2 text-xl font-semibold">{o.title}</h3>
        {o.summary && (
          <p className="mt-2 flex-1 text-sm leading-relaxed text-foreground/70">{o.summary}</p>
        )}
        <Link
          href={`/partners/${o.partnerSlug}`}
          prefetch={false}
          className="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-gold-light after:absolute after:inset-0 after:content-['']"
        >
          View Offer
          <ArrowRight
            aria-hidden
            className="size-4 transition-transform group-hover:translate-x-1.5"
            strokeWidth={1.75}
          />
        </Link>
      </div>
    </article>
  );
}
