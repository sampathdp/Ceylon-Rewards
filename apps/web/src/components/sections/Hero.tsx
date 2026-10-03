import { ArrowRight } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { Container } from "@/components/ui/Container";
import { Reveal } from "@/components/ui/Reveal";
import { HeroCardStack } from "@/components/sections/HeroCardStack";
import {
  HeroCarouselProvider,
  HeroBackgroundLayer,
  HeroSlideNav,
} from "@/components/sections/HeroBackgroundCarousel";

export function Hero() {
  return (
    <HeroCarouselProvider>
      <section className="relative isolate flex min-h-[100svh] flex-col overflow-hidden text-foreground">
        <HeroBackgroundLayer />

        <Container className="grid flex-1 items-center gap-14 pb-10 pt-32 sm:pt-36 lg:grid-cols-[1.15fr_0.85fr] lg:gap-8 lg:pt-32">
          <div className="rounded-[2rem] border border-white/10 bg-black/40 p-7 shadow-[0_30px_80px_-20px_rgba(0,0,0,0.7)] backdrop-blur-2xl sm:p-10 lg:max-w-[640px]">
            <Reveal y={14}>
              <p className="mb-6 flex items-center gap-4 text-[11px] font-semibold uppercase tracking-[0.35em] text-gold-light">
                <span aria-hidden="true" className="h-px w-10 bg-gold/70" />
                The Sri Lankan privilege card
              </p>
            </Reveal>

            <Reveal delay={0.08}>
              <h1 className="text-balance font-serif text-[48px] font-light leading-[0.95] tracking-tight text-white [text-shadow:0_2px_40px_rgba(0,0,0,0.5)] sm:text-7xl lg:text-[88px]">
                Ceylon,
                <br />
                <em className="text-gold-gradient italic">rewarded.</em>
              </h1>
            </Reveal>

            <Reveal delay={0.16}>
              <p className="mt-8 max-w-md text-base leading-relaxed text-white/85 [text-shadow:0_1px_14px_rgba(0,0,0,0.6)] sm:text-lg">
                One card for 500+ restaurants, hotels, spas and salons across the island. Scan, save
                10–25%, repeat.
              </p>
            </Reveal>

            <Reveal
              delay={0.24}
              className="mt-10 flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-7"
            >
              <Button
                href="/register"
                size="lg"
                arrow
                className="shadow-[0_0_30px_-5px_rgba(212,175,55,0.4)]"
              >
                Get Your Card
              </Button>
              <a
                href="/offers"
                className="group inline-flex items-center gap-2 text-sm font-medium text-white/90 transition hover:text-gold-light"
              >
                <span className="border-b border-white/30 pb-0.5 group-hover:border-gold-light">
                  Browse offers near me
                </span>
                <ArrowRight
                  aria-hidden="true"
                  className="size-4 transition-transform group-hover:translate-x-1"
                />
              </a>
            </Reveal>
          </div>

          <Reveal delay={0.2} y={30}>
            <HeroCardStack />
          </Reveal>
        </Container>

        <Container className="pb-8">
          <Reveal delay={0.3}>
            <HeroSlideNav className="border-t border-white/15 pt-4" />
          </Reveal>
        </Container>
      </section>
    </HeroCarouselProvider>
  );
}
