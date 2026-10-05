import { Check, Sparkles, ShieldCheck } from "lucide-react";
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
import { connection } from "next/server";
import { getPlans, orFallback, type ApiPlan } from "@/lib/api/public";
import { site } from "@/lib/data/site";
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "Membership",
  description:
    "A 12-month Ceylon Rewards membership: exclusive privileges across Sri Lanka's finest places, verified by QR.",
  path: "/membership",
});

/** "LKR 5,000" from minor units. */
function formatPrice(plan: ApiPlan): string {
  const value = plan.price.amount / 100;
  return `${plan.price.currency} ${value.toLocaleString("en-LK", { maximumFractionDigits: 2 })}`;
}

export default async function MembershipPage() {
  await connection();
  // Every plan on sale, in the order set in the admin: durations and prices are data, not code.
  const plans = await orFallback(getPlans(), [], "membership plans");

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

      {/* Bespoke Private Club Pricing Presentation */}
      <section className="py-20 bg-[#090807]">
        <Container className="space-y-8">
          {(plans.length ? plans : [undefined]).map((plan) => {
            const benefits = plan?.benefits ?? [];
            return (
              <div
                key={plan?.id ?? "none"}
                className="mx-auto max-w-4xl overflow-hidden rounded-[32px] border border-gold/40 bg-gradient-to-b from-[#14110e] to-[#0a0908] p-1 shadow-[0_35px_80px_-20px_rgba(0,0,0,0.95),0_0_50px_-15px_rgba(212,175,55,0.15)]"
              >
                <div className="grid rounded-[30px] bg-[#0c0a08]/90 md:grid-cols-[1.1fr_1.3fr]">
                  {/* Left Column: Price & Action */}
                  <div className="flex flex-col justify-between border-b border-line/60 p-10 md:border-b-0 md:border-r">
                    <div>
                      <div className="inline-flex items-center gap-2 rounded-full border border-gold/30 bg-gold/10 px-3.5 py-1">
                        <Sparkles className="size-3 text-gold" />
                        <span className="text-[10px] font-semibold uppercase tracking-[0.24em] text-gold-light">
                          {plan?.name ?? "Membership"}
                        </span>
                      </div>

                      <p className="mt-7 font-serif text-5xl font-normal text-gold-gradient sm:text-6xl">
                        {plan ? formatPrice(plan) : "Price on request"}
                      </p>
                      <p className="mt-2 text-sm text-muted">
                        {plan
                          ? `${plan.duration_months} months of membership`
                          : "Contact us for current pricing"}
                      </p>
                    </div>

                    <div className="mt-10">
                      <Button
                        href="/contact?topic=membership"
                        size="lg"
                        arrow
                        className="w-full shadow-[0_0_30px_-5px_rgba(212,175,55,0.4)]"
                      >
                        Get your membership
                      </Button>
                    </div>
                  </div>

                  {/* Right Column: Privilege Breakdown */}
                  <div className="p-10">
                    <p className="text-xs font-semibold uppercase tracking-[0.24em] text-gold">
                      Included Privileges
                    </p>
                    <ul className="mt-6 space-y-4">
                      {benefits.map((b) => (
                        <li key={b} className="flex items-start gap-4">
                          <span className="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border border-gold/60 bg-gold/10 text-gold">
                            <Check aria-hidden="true" className="size-3.5" strokeWidth={2.5} />
                          </span>
                          <span className="text-sm leading-relaxed text-foreground/85 sm:text-base">
                            {b}
                          </span>
                        </li>
                      ))}
                    </ul>

                    <div className="mt-8 flex items-center gap-2 rounded-2xl border border-line bg-black/40 p-4 text-xs text-muted">
                      <ShieldCheck aria-hidden="true" className="size-5 shrink-0 text-gold" />
                      <span>
                        Each card carries a personal QR code that partners verify instantly.
                      </span>
                    </div>
                  </div>
                </div>
              </div>
            );
          })}
        </Container>
      </section>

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
          <a href="/terms" className="underline underline-offset-4 hover:text-gold-light">
            Terms of Service
          </a>
          .
        </p>
      </Container>
    </>
  );
}
