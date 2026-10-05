import { Suspense } from "react";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { Container } from "@/components/ui/Container";
import { OffersView } from "@/components/offers/OffersView";
import { PartnerGridSkeleton } from "@/components/ui/Skeleton";
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "Offers",
  description:
    "Every Ceylon Rewards member offer running now, from dining and hotels to spas, shopping and experiences.",
  path: "/offers",
});

export default function OffersPage() {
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
      <Suspense
        fallback={
          <Container className="py-16">
            <PartnerGridSkeleton />
          </Container>
        }
      >
        <OffersView />
      </Suspense>
    </>
  );
}
