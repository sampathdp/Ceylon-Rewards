import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "Privacy",
  description: "How Ceylon Rewards handles your information.",
  path: "/privacy",
});

export default function PrivacyPage() {
  return (
    <>
      <PageHero title="Privacy" crumbs={[{ name: "Privacy", path: "/privacy" }]} />
      <Container className="max-w-3xl py-16 text-foreground/75">
        <p>
          Placeholder privacy policy. Replace this copy with your approved policy before launch.
        </p>
      </Container>
    </>
  );
}
