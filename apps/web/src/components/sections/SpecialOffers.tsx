"use client";

import { Container } from "@/components/ui/Container";
import {
  SectionHeading,
  TwoTone,
  withCopy,
  type SectionCopy,
} from "@/components/ui/SectionHeading";
import { Button } from "@/components/ui/Button";
import { Reveal } from "@/components/ui/Reveal";
import { OfferCard } from "@/components/cards/OfferCard";
import { getOffers, orFallback } from "@/lib/api/public";
import { mapOffer } from "@/lib/data/partners";
import { useApi } from "@/lib/api/use-api";
import { SectionSkeleton } from "@/components/sections/SectionSkeleton";

/** The offers running right now (featured first), straight from the API. */
const DEFAULTS = {
  eyebrow: "Special offers",
  heading: "Privileges,",
  accent: "ready when you are.",
  intro: "Live now across the partner network. Present your card and the benefit is yours.",
  button: { label: "All offers", href: "/offers" },
};

export function SpecialOffers({
  content,
}: {
  content?: SectionCopy & { button?: { label: string; href: string } | null };
}) {
  const c = withCopy(DEFAULTS, content);
  const { data: page, loading } = useApi(
    () => orFallback(getOffers({ perPage: 4 }), null, "offers"),
    "home-offers",
  );
  if (loading) return <SectionSkeleton />;
  if (!page || page.items.length === 0) return null;

  return (
    <section className="border-t border-line/80 bg-[#090807] py-24 sm:py-32">
      <Container>
        <SectionHeading
          eyebrow={c.eyebrow}
          title={<TwoTone heading={c.heading} accent={c.accent} />}
          description={c.intro || undefined}
          action={
            <Button href={c.button.href} variant="outline" arrow>
              {c.button.label}
            </Button>
          }
        />
        <ul className="mt-12 grid gap-5 md:grid-cols-2">
          {page.items.map(mapOffer).map((o, i) => (
            <Reveal as="li" key={o.id} delay={(i % 2) * 0.06}>
              <OfferCard offer={o} />
            </Reveal>
          ))}
        </ul>
      </Container>
    </section>
  );
}
