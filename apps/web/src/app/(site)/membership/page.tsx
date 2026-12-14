import Link from "next/link";
import { Container } from "@/components/ui/Container";
import { Button } from "@/components/ui/Button";
import { Eyebrow, Serif } from "@/components/ui/SectionHeading";
import { Reveal } from "@/components/ui/Reveal";
import { MembershipCard } from "@/components/membership/MembershipCard";
import { HowItWorks } from "@/components/sections/HowItWorks";
import { MembershipSection } from "@/components/sections/MembershipSection";
import { Breadcrumb } from "@/components/ui/Breadcrumb";
import { JsonLd } from "@/components/seo/JsonLd";
import { LuxuryParticles } from "@/components/ui/LuxuryParticles";
import { MembershipPlans } from "@/components/membership/MembershipPlans";
import { site } from "@/lib/data/site";
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "Membership",
  description:
    "A 12-month Ceylon Rewards membership: exclusive privileges across Sri Lanka's finest places, verified by QR.",
  path: "/membership",
});

export default function MembershipPage() {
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

      {/* Hero Section */}
      <section className="relative isolate overflow-hidden pb-20 pt-36 sm:pt-44 bg-[#050505]">
        <div
          aria-hidden="true"
          className="absolute inset-0 -z-20 bg-[radial-gradient(ellipse_at_top_right,rgba(212,175,55,0.15),transparent_65%)]"
        />
        <LuxuryParticles quantity={45} className="-z-10 opacity-70" />

        <Container className="grid items-center gap-14 lg:grid-cols-2 lg:gap-16">
          <div>
            <div className="mb-8">
              <Breadcrumb items={[{ name: "Membership", path: "/membership" }]} />
            </div>
            <Eyebrow>Private Club</Eyebrow>
            <h1 className="text-balance text-4xl font-semibold leading-[1.04] tracking-tight sm:text-6xl lg:text-7xl">
              Membership that pays you back in <Serif>experiences.</Serif>
            </h1>
            <p className="mt-6 max-w-lg text-base leading-relaxed text-foreground/80 sm:text-lg">
              Twelve months of unmatched privileges at Sri Lanka&apos;s finest dining rooms,
              boutique hotels, Ayurvedic retreats, and island experiences.
            </p>
          </div>

          <Reveal>
            <MembershipCard priority flippable className="mx-auto max-w-[540px]" showFlipHint />
          </Reveal>
        </Container>
      </section>

      <MembershipPlans />

      <HowItWorks />

      {/* FAQ Section */}
      <section id="faq" className="border-t border-line/80 bg-[#050505] py-24 sm:py-32">
        <Container className="grid gap-14 lg:grid-cols-[1fr_1.6fr]">
          <div>
            <Eyebrow>FAQ</Eyebrow>
            <h2 className="font-serif text-4xl font-medium tracking-tight text-white sm:text-5xl">
              Frequently asked <Serif>inquiries.</Serif>
            </h2>
            <p className="mt-4 text-sm leading-relaxed text-muted">
              Everything you need to know about acquiring, using, and enjoying your Ceylon Rewards
              card.
            </p>
          </div>

          <div className="divide-y divide-line/60 border-y border-line/60">
            {site.faqs.map((f) => (
              <details key={f.q} className="group py-6">
                <summary className="flex cursor-pointer list-none items-center justify-between gap-6 text-lg font-medium text-foreground transition-colors group-hover:text-gold-light [&::-webkit-details-marker]:hidden">
                  <span>{f.q}</span>
                  <span
                    aria-hidden="true"
                    className="font-serif text-2xl text-gold transition-transform duration-300 group-open:rotate-45"
                  >
                    +
                  </span>
                </summary>
                <p className="mt-4 max-w-xl text-sm leading-relaxed text-foreground/75 sm:text-base">
                  {f.a}
                </p>
              </details>
            ))}
          </div>
        </Container>
      </section>

      <MembershipSection showCta={false} />

      <Container className="pb-16 text-center">
        <Button href="/contact?topic=membership" size="lg" arrow>
          Become a Member
        </Button>
        <p className="mt-6 text-sm text-muted">
          Terms apply. View our{" "}
          <Link href="/terms" className="underline underline-offset-4 hover:text-gold-light">
            Terms of Service
          </Link>
          .
        </p>
      </Container>
    </>
  );
}
