"use client";

import { useSearchParams } from "next/navigation";
import { Container } from "@/components/ui/Container";
import { Reveal } from "@/components/ui/Reveal";
import { OfferCard } from "@/components/cards/OfferCard";
import { Pagination } from "@/components/partners/Pagination";
import { EmptyState } from "@/components/ui/EmptyState";
import { Button } from "@/components/ui/Button";
import { PartnerGridSkeleton } from "@/components/ui/Skeleton";
import { getOffers, orFallback } from "@/lib/api/public";
import { useApi } from "@/lib/api/use-api";
import { mapOffer } from "@/lib/data/partners";

/** Every running offer, loaded in the browser; the page number comes from the address. */
export function OffersView() {
  const raw = Number.parseInt(useSearchParams().get("page") ?? "1", 10);
  const page = Number.isInteger(raw) && raw > 0 && raw < 10000 ? raw : 1;

  const { data: result, loading } = useApi(
    () => orFallback(getOffers({ page, perPage: 12 }), null, "offers"),
    `offers|${page}`,
  );

  return (
    <Container className="py-16">
      {loading ? (
        <div aria-busy="true">
          <PartnerGridSkeleton />
        </div>
      ) : result === null || result === undefined ? (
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
  );
}
