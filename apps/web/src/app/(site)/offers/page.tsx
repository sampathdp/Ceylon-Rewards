import { connection } from "next/server";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { Reveal } from "@/components/ui/Reveal";
import { OfferCard } from "@/components/cards/OfferCard";
import { Pagination } from "@/components/partners/Pagination";
import { EmptyState } from "@/components/ui/EmptyState";
import { Button } from "@/components/ui/Button";
import { getOffers, orFallback } from "@/lib/api/public";
import { mapOffer } from "@/lib/data/partners";
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "Offers",
  description:
    "Every Ceylon Rewards member offer running now, from dining and hotels to spas, shopping and experiences.",
  path: "/offers",
});

export default async function OffersPage({ searchParams }: PageProps<"/offers">) {
  await connection();
  const raw = Number.parseInt(String((await searchParams).page ?? "1"), 10);
  const page = Number.isInteger(raw) && raw > 0 && raw < 10000 ? raw : 1;

  const result = await orFallback(getOffers({ page, perPage: 12 }), null, "offers");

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
        {result === null ? (
          <EmptyState
            title="We couldn't load our offers."
            description="This is on our side. Please try again in a moment."
            action={<Button href="/offers">Try again</Button>}
          />
        ) : result.items.length === 0 ? (
          <EmptyState
            title="New offers are on their way."
            description="Check back soon, or meet the partners behind them."
            action={<Button href="/partners">Explore partners</Button>}
          />
        ) : (
          <>
            <ul className="grid gap-5 md:grid-cols-2">
              {result.items.map(mapOffer).map((o, i) => (
                <Reveal as="li" key={o.id} delay={(i % 2) * 0.06}>
                  <OfferCard offer={o} />
                </Reveal>
              ))}
            </ul>
            <Pagination meta={result.meta} basePath="/offers" params={{}} />
          </>
        )}
      </Container>
    </>
  );
}
