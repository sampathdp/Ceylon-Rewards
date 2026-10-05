import { connection } from "next/server";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { PartnerDirectory, type DirectoryParams } from "@/components/partners/PartnerDirectory";
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "Partners",
  description:
    "Browse Ceylon Rewards partners across Sri Lanka: restaurants, hotels, spas, salons, cafés, shopping and experiences.",
  path: "/partners",
});

export default async function PartnersPage({ searchParams }: PageProps<"/partners">) {
  await connection();
  const params = (await searchParams) as DirectoryParams;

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
        <PartnerDirectory params={params} basePath="/partners" />
      </Container>
    </>
  );
}
