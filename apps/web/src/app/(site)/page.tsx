import { Suspense } from "react";
import { connection } from "next/server";
import { Hero } from "@/components/sections/Hero";
import { Stats } from "@/components/sections/Stats";
import { Discover } from "@/components/sections/Discover";
import { FeaturedPartners } from "@/components/sections/FeaturedPartners";
import { SpecialOffers } from "@/components/sections/SpecialOffers";
import { Experiences } from "@/components/sections/Experiences";
import { MembershipSection } from "@/components/sections/MembershipSection";
import { HowItWorks } from "@/components/sections/HowItWorks";
import { QrExperience } from "@/components/sections/QrExperience";
import { PartnerCta } from "@/components/sections/PartnerCta";
import { Container } from "@/components/ui/Container";
import { PartnerGridSkeleton, Skeleton } from "@/components/ui/Skeleton";
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "Ceylon Rewards — Discover the better side of Ceylon",
  description:
    "One membership. Exclusive privileges across Sri Lanka's finest restaurants, hotels, spas, salons and more.",
  path: "/",
});

/** Placeholder with the section's own rhythm, so the page does not jump when content streams in. */
function SectionSkeleton({ grid = false }: { grid?: boolean }) {
  return (
    <Container className="py-24 sm:py-32">
      <Skeleton className="mb-4 h-4 w-32" />
      <Skeleton className="mb-12 h-14 w-2/3 max-w-xl" />
      {grid ? <PartnerGridSkeleton count={3} /> : <Skeleton className="h-72 w-full" />}
    </Container>
  );
}

export default async function Home() {
  // Catalogue data is read at request time (and cached for a minute by the data cache).
  // Without this the page would be frozen at build time, possibly with an empty API.
  await connection();

  return (
    <>
      <Hero />
      <Suspense fallback={null}>
        <Stats />
      </Suspense>
      <Suspense fallback={<SectionSkeleton />}>
        <Discover />
      </Suspense>
      <Suspense fallback={<SectionSkeleton grid />}>
        <FeaturedPartners />
      </Suspense>
      <Suspense fallback={<SectionSkeleton />}>
        <SpecialOffers />
      </Suspense>
      <Experiences />
      <Suspense fallback={<SectionSkeleton />}>
        <MembershipSection />
      </Suspense>
      <HowItWorks />
      <QrExperience />
      <PartnerCta />
    </>
  );
}
