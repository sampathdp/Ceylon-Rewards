import { Suspense } from "react";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { PartnerDirectory } from "@/components/partners/PartnerDirectory";
import { PartnerGridSkeleton } from "@/components/ui/Skeleton";
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "Partners",
  description:
    "Browse Ceylon Rewards partners across Sri Lanka: restaurants, hotels, spas, salons, cafés, shopping and experiences.",
  path: "/partners",
});

export default function PartnersPage() {
  return (
    <>
      <PageHero
        compact
        title={
          <>
            Explore <Serif>Places</Serif>
          </>
        }
        description="Browse exclusive privileges across Sri Lanka's finest partners."
        crumbs={[{ name: "Partners", path: "/partners" }]}
      />
      <Container className="py-6 sm:py-10">
        <Suspense fallback={<PartnerGridSkeleton />}>
          <PartnerDirectory basePath="/partners" />
        </Suspense>
      </Container>
    </>
  );
}
