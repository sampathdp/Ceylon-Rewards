import { Container } from "@/components/ui/Container";
import { SectionHeading, Serif } from "@/components/ui/SectionHeading";
import { Button } from "@/components/ui/Button";
import { Reveal } from "@/components/ui/Reveal";
import { PartnerCard } from "@/components/cards/PartnerCard";
import { featuredPartners } from "@/lib/data/partners";

export function FeaturedPartners() {
  const list = featuredPartners().slice(0, 6);
  return (
    <section className="pb-24 sm:pb-32">
      <Container>
        <SectionHeading
          eyebrow="Featured partners"
          title={
            <>
              Member favourites, <Serif>this season.</Serif>
            </>
          }
          action={
            <Button href="/partners" variant="outline" arrow>
              All partners
            </Button>
          }
        />
        {/* Mobile: swipeable rail. Desktop: grid. */}
        <div className="no-scrollbar -mx-5 mt-12 flex snap-x snap-mandatory gap-4 overflow-x-auto px-5 pb-4 sm:mx-0 sm:grid sm:grid-cols-2 sm:gap-6 sm:overflow-visible sm:px-0 lg:grid-cols-3">
          {list.map((p, i) => (
            <Reveal
              key={p.id}
              delay={(i % 3) * 0.07}
              className="w-[82%] shrink-0 snap-center sm:w-auto"
            >
              <PartnerCard partner={p} />
            </Reveal>
          ))}
        </div>
      </Container>
    </section>
  );
}
