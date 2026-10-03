import Image from "next/image";
import Link from "next/link";
import { ArrowRight } from "lucide-react";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { Reveal } from "@/components/ui/Reveal";
import { DiscountBadge, Monogram } from "@/components/ui/Badge";
import { activePartners } from "@/lib/data/partners";
import { getCategory } from "@/lib/data/categories";
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "Offers",
  description:
    "Every Ceylon Rewards member offer, from dining and hotels to spas, shopping and experiences.",
  path: "/offers",
});

export default function OffersPage() {
  const list = [...activePartners()].sort((a, b) => b.discount - a.discount);
  return (
    <>
      <PageHero
        eyebrow="Offers"
        title={
          <>
            Privileges, <Serif>ready when you are.</Serif>
          </>
        }
        description="Present your card or QR code and the benefit is yours."
        crumbs={[{ name: "Offers", path: "/offers" }]}
      />
      <Container className="py-16">
        <ul className="grid gap-5 md:grid-cols-2">
          {list.map((p, i) => (
            <Reveal as="li" key={p.id} delay={(i % 2) * 0.06}>
              <Link
                href={`/partners/${p.slug}`}
                className="group flex h-full overflow-hidden rounded-3xl border border-line bg-surface transition-all duration-500 hover:border-line-strong hover:shadow-[0_30px_60px_-30px_rgba(0,0,0,0.9)]"
              >
                <div className="relative w-2/5 shrink-0 overflow-hidden">
                  <Image
                    src={p.coverImage}
                    alt=""
                    fill
                    sizes="(min-width:768px) 20vw, 40vw"
                    className="object-cover transition-transform duration-[900ms] group-hover:scale-105"
                  />
                  <Monogram text={p.logoText} className="absolute bottom-3 left-3" />
                </div>
                <div className="flex flex-1 flex-col p-6">
                  <DiscountBadge value={p.discount} className="self-start" />
                  <p className="mt-4 text-[11px] font-semibold uppercase tracking-[0.24em] text-gold">
                    {getCategory(p.category)?.name} · {p.location}
                  </p>
                  <h2 className="mt-2 text-xl font-semibold">{p.name}</h2>
                  <p className="mt-2 flex-1 text-sm leading-relaxed text-foreground/70">
                    {p.offerDescription}
                  </p>
                  <span className="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-gold-light">
                    View Offer{" "}
                    <ArrowRight
                      aria-hidden
                      className="size-4 transition-transform group-hover:translate-x-1.5"
                      strokeWidth={1.75}
                    />
                  </span>
                </div>
              </Link>
            </Reveal>
          ))}
        </ul>
      </Container>
    </>
  );
}
