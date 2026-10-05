import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "Terms",
  description: "Terms of membership for Ceylon Rewards.",
  path: "/terms",
});

export default function TermsPage() {
  return (
    <>
      <PageHero title="Terms" crumbs={[{ name: "Terms", path: "/terms" }]} />
      <Container className="max-w-3xl py-16 text-foreground/75">
        <p>
          Placeholder terms. Membership is valid for 12 months from activation, is non-transferable,
          and offers are subject to each partner&apos;s conditions. Replace this copy with your
          approved legal terms before launch.
        </p>
      </Container>
    </>
  );
}
