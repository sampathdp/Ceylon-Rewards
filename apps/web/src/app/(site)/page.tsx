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
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "Ceylon Rewards — Discover the better side of Ceylon",
  description:
    "One membership. Exclusive privileges across Sri Lanka's finest restaurants, hotels, spas, salons and more.",
  path: "/",
});

export default function Home() {
  // Catalogue sections load their own data in the browser (the site is a static export),
  // so a new partner or offer shows up without a rebuild.
  return (
    <>
      <Hero />
      <Stats />
      <Discover />
      <FeaturedPartners />
      <SpecialOffers />
      <Experiences />
      <MembershipSection />
      <HowItWorks />
      <QrExperience />
      <PartnerCta />
    </>
  );
}
