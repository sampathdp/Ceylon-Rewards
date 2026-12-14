import { ArrowRight, Sparkles, Star, Crown } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { SiteLink } from "@/components/site-pages/SiteLinks";
import { Container } from "@/components/ui/Container";
import { withCopy, type SectionCopy } from "@/components/ui/SectionHeading";
import { Reveal } from "@/components/ui/Reveal";
import { HeroCardStack } from "@/components/sections/HeroCardStack";
import {
  HeroCarouselProvider,
  HeroBackgroundLayer,
  HeroSlideNav,
  type HeroSlide,
} from "@/components/sections/HeroBackgroundCarousel";

type Link = { label: string; href: string };

export type HeroContent = SectionCopy & {
  primary?: Link | null;
  secondary?: Link | null;
  rating?: string | null;
  members?: string | null;
  slides?: HeroSlide[] | null;
};

const DEFAULTS = {
  eyebrow: "Private Lifestyle Membership · Sri Lanka",
  heading: "Ceylon,",
  accent: "rewarded.",
  intro:
    "One membership card for Sri Lanka's finest restaurants, hotels, spas, and salons. Present it, enjoy exclusive privileges, repeat.",
  primary: { label: "Get Your Card", href: "/register" } as Link,
  secondary: { label: "Browse Offers", href: "/offers" } as Link,
  rating: "4.9/5",
  members: "2,500+ Discerning Members",
  slides: [] as HeroSlide[],
};

export function Hero({ content }: { content?: HeroContent }) {
  const c = withCopy(DEFAULTS, content);
  return (
    <HeroCarouselProvider slides={c.slides}>
      <section className="relative isolate flex min-h-[100svh] flex-col justify-between overflow-hidden text-foreground">
        <HeroBackgroundLayer />

        <Container className="grid flex-1 items-center gap-12 pb-10 pt-36 sm:pt-40 lg:grid-cols-[1.1fr_0.9fr] lg:gap-12 lg:pt-36">
          {/* Left Column: Full Bleed Luxury Typography */}
          <div className="relative z-10 max-w-2xl">
            <Reveal y={14}>
              <div className="inline-flex items-center gap-2 rounded-full border border-gold/40 bg-black/60 px-4 py-1.5 backdrop-blur-xl shadow-[0_0_15px_rgba(212,175,55,0.15)]">
                <Sparkles className="size-3.5 text-gold shrink-0" />
                <span className="text-[11px] font-semibold uppercase tracking-[0.3em] text-gold-light">
                  {c.eyebrow}
                </span>
              </div>
            </Reveal>

            <Reveal delay={0.08}>
              <h1 className="mt-6 font-serif text-5xl font-light leading-[0.92] tracking-tight text-white sm:text-7xl lg:text-[84px] drop-shadow-[0_4px_30px_rgba(0,0,0,0.8)]">
                {c.heading}
                {c.heading && c.accent && <br />}
                {c.accent && (
                  <span className="font-serif italic text-gold-gradient font-normal">
                    {c.accent}
                  </span>
                )}
              </h1>
            </Reveal>

            <Reveal delay={0.16}>
              <p className="mt-6 max-w-lg text-base leading-relaxed text-white/90 sm:text-lg drop-shadow-[0_2px_10px_rgba(0,0,0,0.9)]">
                {c.intro}
              </p>
            </Reveal>

            <Reveal
              delay={0.24}
              className="mt-9 flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-6"
            >
              <Button
                href={c.primary.href}
                size="lg"
                arrow
                className="shadow-[0_0_35px_rgba(212,175,55,0.45)]"
              >
                {c.primary.label}
              </Button>
              <SiteLink
                href={c.secondary.href}
                className="group inline-flex items-center gap-2.5 rounded-full border border-white/20 bg-black/40 px-6 py-3.5 text-sm font-medium text-white backdrop-blur-md transition-all duration-300 hover:border-gold hover:bg-gold/15 hover:text-gold-light"
              >
                <span>{c.secondary.label}</span>
                <ArrowRight
                  aria-hidden="true"
                  className="size-4 transition-transform group-hover:translate-x-1 text-gold"
                />
              </SiteLink>
            </Reveal>

            {/* Trust Pill / Member Badge */}
            <Reveal delay={0.3} className="mt-10 pt-6 border-t border-white/15">
              <div className="flex flex-wrap items-center gap-6 text-xs text-white/80">
                <div className="flex items-center gap-1 text-gold">
                  <Star className="size-3.5 fill-gold text-gold" />
                  <Star className="size-3.5 fill-gold text-gold" />
                  <Star className="size-3.5 fill-gold text-gold" />
                  <Star className="size-3.5 fill-gold text-gold" />
                  <Star className="size-3.5 fill-gold text-gold" />
                  <span className="ml-1.5 font-bold text-white">{c.rating}</span>
                </div>
                <div className="h-3 w-px bg-white/20" />
                <div className="flex items-center gap-2">
                  <Crown className="size-3.5 text-gold" />
                  <span>{c.members}</span>
                </div>
              </div>
            </Reveal>
          </div>

          {/* Right Column: 3D Three.js Card Stage */}
          <Reveal delay={0.2} y={30} className="relative">
            <HeroCardStack />
          </Reveal>
        </Container>

        <Container className="pb-8 relative z-20">
          <Reveal delay={0.3}>
            <HeroSlideNav className="border-t border-white/15 pt-4 backdrop-blur-md" />
          </Reveal>
        </Container>
      </section>
    </HeroCarouselProvider>
  );
}
