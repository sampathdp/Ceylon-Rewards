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
import { PartnerCard } from "@/components/cards/PartnerCard";
import { getPartners, orFallback } from "@/lib/api/public";
import { mapPartner } from "@/lib/data/partners";
import { useApi } from "@/lib/api/use-api";
import { SectionSkeleton } from "@/components/sections/SectionSkeleton";

/** Featured partners from the API; if none are flagged yet, the first of the directory. */
const DEFAULTS = {
  eyebrow: "Featured partners",
  heading: "Member favourites,",
  accent: "this season.",
  intro: "",
  button: { label: "All partners", href: "/partners" },
};

export function FeaturedPartners({
  content,
}: {
  content?: SectionCopy & { button?: { label: string; href: string } | null };
}) {
  const c = withCopy(DEFAULTS, content);
  const { data: page, loading } = useApi(async () => {
    const featured = await orFallback(
      getPartners({ featured: true, perPage: 6 }),
      null,
      "featured partners",
    );
    return featured && featured.items.length > 0
      ? featured
      : await orFallback(getPartners({ perPage: 6 }), null, "partners");
  }, "featured-partners");
  if (loading) return <SectionSkeleton grid />;

  // Nothing to show (empty directory or API down): omit the section rather than show an empty shell.
  if (!page || page.items.length === 0) return null;

  return (
    <section className="pb-24 sm:pb-32">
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
        {/* Mobile: swipeable rail. Desktop: grid. */}
        <ul className="no-scrollbar -mx-5 mt-12 flex snap-x snap-mandatory gap-4 overflow-x-auto px-5 pb-4 sm:mx-0 sm:grid sm:grid-cols-2 sm:gap-6 sm:overflow-visible sm:px-0 lg:grid-cols-3">
          {page.items.map(mapPartner).map((p, i) => (
            <Reveal
              as="li"
              key={p.id}
              delay={(i % 3) * 0.07}
              className="w-[82%] shrink-0 snap-center sm:w-auto"
            >
              <PartnerCard partner={p} />
            </Reveal>
          ))}
        </ul>
      </Container>
    </section>
  );
}
