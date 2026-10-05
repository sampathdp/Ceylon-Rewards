import { Container } from "@/components/ui/Container";
import { Button } from "@/components/ui/Button";
import { PageHero } from "@/components/sections/PageHero";
import { HowItWorks } from "@/components/sections/HowItWorks";
import { QrExperience } from "@/components/sections/QrExperience";
import { Eyebrow, Serif } from "@/components/ui/SectionHeading";
import { JsonLd } from "@/components/seo/JsonLd";
import { site } from "@/lib/data/site";
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "How it works",
  description:
    "Get your Ceylon Rewards card, discover partners across Sri Lanka, and present your QR code to enjoy your privilege. No vouchers, no codes.",
  path: "/how-it-works",
});

export default function HowItWorksPage() {
  const faqLd = {
    "@context": "https://schema.org",
    "@type": "FAQPage",
    mainEntity: site.faqs.map((f) => ({
      "@type": "Question",
      name: f.q,
      acceptedAnswer: { "@type": "Answer", text: f.a },
    })),
  };

  return (
    <>
      <JsonLd data={faqLd} />
      <PageHero
        eyebrow="How it works"
        title={
          <>
            Three steps. <Serif>No vouchers.</Serif>
          </>
        }
        description="Get your card, find a partner, present your QR code. The privilege is applied at the counter."
        crumbs={[{ name: "How it works", path: "/how-it-works" }]}
      />

      <HowItWorks />
      <QrExperience />

      <section className="border-t border-line/80 bg-[#050505] py-24 sm:py-32">
        <Container className="grid gap-14 lg:grid-cols-[1fr_1.6fr]">
          <div>
            <Eyebrow>Good to know</Eyebrow>
            <h2 className="font-serif text-4xl font-medium tracking-tight text-white sm:text-5xl">
              Common <Serif>questions.</Serif>
            </h2>
          </div>
          <dl className="divide-y divide-line/60 border-y border-line/60">
            {site.faqs.map((f) => (
              <div key={f.q} className="py-6">
                <dt className="text-lg font-medium text-foreground">{f.q}</dt>
                <dd className="mt-3 max-w-xl text-sm leading-relaxed text-foreground/75 sm:text-base">
                  {f.a}
                </dd>
              </div>
            ))}
          </dl>
        </Container>
      </section>

      <Container className="pb-24 text-center">
        <Button href="/membership" size="lg" arrow>
          See membership
        </Button>
      </Container>
    </>
  );
}
