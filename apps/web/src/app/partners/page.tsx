import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { PartnerExplorer } from "@/components/partners/PartnerExplorer";
import { activePartners, districts } from "@/lib/data/partners";
import { categories } from "@/lib/data/categories";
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
        eyebrow="Partners"
        title={
          <>
            Places <Serif>worth knowing.</Serif>
          </>
        }
        description="Every partner offers a privilege reserved for Ceylon Rewards members."
        crumbs={[{ name: "Partners", path: "/partners" }]}
      />
      <Container className="py-16">
        <PartnerExplorer
          partners={activePartners()}
          categories={categories.map(({ slug, name }) => ({ slug, name }))}
          districts={districts()}
        />
      </Container>
    </>
  );
}
