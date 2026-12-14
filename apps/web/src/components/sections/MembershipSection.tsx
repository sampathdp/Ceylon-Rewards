"use client";

import { Check, Sparkles } from "lucide-react";
import { Container } from "@/components/ui/Container";
import { Eyebrow, TwoTone, withCopy, type SectionCopy } from "@/components/ui/SectionHeading";
import { Button } from "@/components/ui/Button";
import { Reveal } from "@/components/ui/Reveal";
import { MembershipCard } from "@/components/membership/MembershipCard";
import { LuxuryParticles } from "@/components/ui/LuxuryParticles";
import { getPlans, orFallback } from "@/lib/api/public";
import { useApi } from "@/lib/api/use-api";

type Link = { label: string; href: string };

const DEFAULTS = {
  eyebrow: "The Privileges",
  heading: "One card.",
  accent: "A year of possibilities.",
  intro:
    "Designed for those who appreciate the extraordinary. Enjoy instant privileges wherever your travels take you across Sri Lanka.",
  note: "Matte Black Physical Card + Instant Apple & Google Wallet Pass",
  button: { label: "Get Your Ceylon Rewards Card", href: "/membership" } as Link,
};

export function MembershipSection({
  showCta = true,
  content,
  benefits: given,
}: {
  showCta?: boolean;
  content?: SectionCopy & { note?: string | null; button?: Link | null };
  /** Benefits to list instead of the main site's plan (an organization's own plan). */
  benefits?: string[] | null;
}) {
  const c = withCopy(DEFAULTS, content);
  const { data: plans } = useApi(
    () => (given ? Promise.resolve([]) : orFallback(getPlans(), [], "membership plans")),
    given ? "plans-given" : "plans",
  );
  // The benefits are the plan's own, managed in the admin; none are typed in here.
  // The promo shows the longest plan; every plan is listed on /membership.
  const plan = [...(plans ?? [])].sort((a, b) => b.duration_months - a.duration_months)[0];
  const benefits = given ?? plan?.benefits ?? [];

  return (
    <section className="relative isolate overflow-hidden py-24 sm:py-32 bg-black">
      {/* Subtle background ambient light */}
      <div
        aria-hidden="true"
        className="pointer-events-none absolute inset-x-0 top-1/2 -z-10 h-[580px] -translate-y-1/2 bg-[radial-gradient(ellipse_at_center,rgba(223,183,74,0.04),transparent_70%)]"
      />
      <LuxuryParticles quantity={20} className="-z-10 opacity-30" />

      <Container className="grid items-center gap-14 lg:grid-cols-2 lg:gap-16">
        {/* Left Column: 3D Membership Card Presentation */}
        <Reveal className="relative">
          <div className="relative mx-auto max-w-[560px]">
            <MembershipCard side="front" flippable className="w-full" showFlipHint />
          </div>
          <div className="mt-8 flex items-center justify-center gap-2 text-xs uppercase tracking-[0.24em] text-muted">
            <Sparkles className="size-3 text-gold" />
            <span>{c.note}</span>
          </div>
        </Reveal>

        {/* Right Column: Narrative & Connected Benefits List */}
        <div>
          <Reveal>
            <Eyebrow>{c.eyebrow}</Eyebrow>
            <h2 className="text-balance text-4xl font-semibold leading-[1.08] tracking-tight sm:text-5xl lg:text-6xl">
              <TwoTone heading={c.heading} accent={c.accent} split />
            </h2>
            <p className="mt-6 text-base leading-relaxed text-foreground/75 sm:text-lg">
              {c.intro}
            </p>
          </Reveal>

          {/* Animated Gilded Connecting Benefits List */}
          {benefits.length > 0 && (
            <ul className="relative mt-10 space-y-2">
              {/* Fine gold connecting line */}
              <span
                aria-hidden="true"
                className="absolute bottom-5 left-[17px] top-5 w-px origin-top bg-gradient-to-b from-gold via-gold/40 to-transparent"
              />

              {benefits.map((b, i) => (
                <Reveal
                  as="li"
                  key={b}
                  delay={i * 0.06}
                  className="group relative flex items-center gap-5 py-3"
                >
                  <span className="relative z-10 flex size-[34px] shrink-0 items-center justify-center rounded-full border border-gold/70 bg-[#0a0a0a] text-gold shadow-[0_0_15px_-3px_rgba(212,175,55,0.4)] transition-transform duration-300 group-hover:scale-110">
                    <Check aria-hidden="true" className="size-4" strokeWidth={2.2} />
                  </span>
                  <span className="text-base text-foreground/85 transition-colors duration-300 group-hover:text-white sm:text-lg">
                    {b}
                  </span>
                </Reveal>
              ))}
            </ul>
          )}

          {showCta && (
            <Reveal delay={0.25} className="mt-10 flex flex-col gap-4 sm:flex-row sm:items-center">
              <Button
                href={c.button.href}
                size="lg"
                arrow
                className="shadow-[0_0_35px_-8px_rgba(212,175,55,0.4)]"
              >
                {c.button.label}
              </Button>
            </Reveal>
          )}
        </div>
      </Container>
    </section>
  );
}
