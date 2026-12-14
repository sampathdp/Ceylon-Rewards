"use client";

import Image from "next/image";
import { SiteLink } from "@/components/site-pages/SiteLinks";
import { useRef } from "react";
import { ArrowUpRight, ChevronLeft, ChevronRight } from "lucide-react";
import { Container } from "@/components/ui/Container";
import {
  SectionHeading,
  TwoTone,
  withCopy,
  type SectionCopy,
} from "@/components/ui/SectionHeading";
import { images } from "@/lib/images";

export type Experience = {
  title: string;
  note?: string | null;
  /** Image address; left out, a photograph from the main site is used. */
  img?: string | null;
  href?: string | null;
};

const experiences: Experience[] = [
  {
    title: "Luxury dining",
    note: "Tasting menus & candlelit courtyards",
    img: images.restaurants2,
    href: "/categories/restaurants",
  },
  {
    title: "Boutique hotels",
    note: "Heritage stays with storied architecture",
    img: images.hotels3,
    href: "/categories/hotels",
  },
  {
    title: "Wellness & Ayurvedic",
    note: "Herbal rituals & quiet pavilions to reset",
    img: images.spas,
    href: "/categories/spas",
  },
  {
    title: "Highland Escapes",
    note: "Tea-country trails & mountain mist",
    img: images.experiences,
    href: "/categories/experiences",
  },
  {
    title: "Haute Handlooms",
    note: "Curated island designers & silk ateliers",
    img: images.shopping,
    href: "/categories/shopping",
  },
  {
    title: "Nightlife & Lounges",
    note: "After-dark speakeasies & jazz rooms",
    img: images.entertainment,
    href: "/categories/entertainment",
  },
  {
    title: "Coastal Escapes",
    note: "Private beachfront villas from coast to hills",
    img: images.resort,
    href: "/partners",
  },
];

const DEFAULTS = {
  eyebrow: "Curated Itineraries",
  heading: "Experiences worth",
  accent: "leaving home for.",
  intro:
    "From secluded tea bungalow terraces to candlelit ocean ramparts, explore unforgettable ways to spend your days across the island.",
  tag: "Private Access",
  items: experiences,
};

export function Experiences({
  content,
}: {
  content?: SectionCopy & { tag?: string | null; items?: Experience[] | null };
}) {
  const c = withCopy(DEFAULTS, content);
  const scrollRef = useRef<HTMLUListElement>(null);

  const scroll = (direction: "left" | "right") => {
    if (!scrollRef.current) return;
    const amount = direction === "left" ? -440 : 440;
    scrollRef.current.scrollBy({ left: amount, behavior: "smooth" });
  };

  return (
    <section className="relative overflow-hidden border-t border-line/80 bg-[#090807] py-24 sm:py-32">
      {/* Ambient background glow */}
      <div
        aria-hidden="true"
        className="pointer-events-none absolute right-0 top-1/4 -z-10 h-96 w-96 rounded-full bg-gold/5 blur-[120px]"
      />

      <Container>
        <div className="flex flex-col justify-between gap-6 sm:flex-row sm:items-end">
          <SectionHeading
            eyebrow={c.eyebrow}
            title={<TwoTone heading={c.heading} accent={c.accent} />}
            description={c.intro}
          />

          {/* Navigation Controls */}
          <div className="flex items-center gap-3 self-start sm:self-end">
            <button
              onClick={() => scroll("left")}
              aria-label="Previous experiences"
              className="flex size-11 items-center justify-center rounded-full border border-line-strong bg-surface text-foreground transition-all duration-300 hover:border-gold hover:bg-gold/10 hover:text-gold-light active:scale-95"
            >
              <ChevronLeft className="size-5" />
            </button>
            <button
              onClick={() => scroll("right")}
              aria-label="Next experiences"
              className="flex size-11 items-center justify-center rounded-full border border-line-strong bg-surface text-foreground transition-all duration-300 hover:border-gold hover:bg-gold/10 hover:text-gold-light active:scale-95"
            >
              <ChevronRight className="size-5" />
            </button>
          </div>
        </div>
      </Container>

      {/* Horizontal Carousel */}
      <ul
        ref={scrollRef}
        tabIndex={0}
        aria-label="Featured experiences, scroll horizontally"
        className="no-scrollbar mt-14 flex snap-x snap-mandatory gap-5 overflow-x-auto px-5 pb-6 sm:gap-6 sm:px-8 lg:px-[max(3rem,calc((100vw-1320px)/2+3rem))]"
      >
        {c.items.map((e, i) => (
          <li
            key={`${i}-${e.title}`}
            className={`shrink-0 snap-start ${
              i % 2 === 1
                ? "w-[75vw] sm:w-[360px] lg:w-[400px]"
                : "w-[82vw] sm:w-[420px] lg:w-[460px]"
            }`}
          >
            <SiteLink
              href={e.href || "/partners"}
              prefetch={false}
              className={`group relative block overflow-hidden rounded-[28px] border border-line bg-surface transition-all duration-700 ease-[var(--ease-luxe)] hover:border-gold/50 hover:shadow-[0_30px_70px_-20px_rgba(0,0,0,0.95),0_0_40px_-10px_rgba(212,175,55,0.22)] ${
                i % 2 === 1 ? "aspect-[3/4] lg:mt-10" : "aspect-[3/4]"
              }`}
            >
              <Image
                src={e.img || experiences[i % experiences.length].img!}
                alt={e.note ? `${e.title}: ${e.note}` : e.title}
                fill
                sizes="(min-width:1024px) 460px, 85vw"
                className="object-cover transition-transform duration-[1200ms] ease-[var(--ease-luxe)] group-hover:scale-[1.08] filter brightness-[0.88] contrast-[1.05]"
              />

              {/* Gradient Vignettes */}
              <div
                aria-hidden="true"
                className="absolute inset-0 bg-gradient-to-t from-black/95 via-black/30 to-transparent"
              />
              <div
                aria-hidden="true"
                className="absolute inset-0 bg-[radial-gradient(ellipse_at_top,transparent_60%,rgba(0,0,0,0.7)_100%)]"
              />

              {/* Top Badge */}
              <div className="absolute left-6 top-6 flex items-center gap-2">
                <span className="font-serif text-sm italic text-gold-light/90">
                  {String(i + 1).padStart(2, "0")}
                </span>
                <span className="h-px w-5 bg-gold/40" />
              </div>

              {/* Bottom Information */}
              <div className="absolute inset-x-0 bottom-0 flex items-end justify-between p-6 sm:p-7">
                <div>
                  <p className="text-[10px] font-semibold uppercase tracking-[0.26em] text-gold">
                    {c.tag}
                  </p>
                  <h3 className="mt-1.5 font-serif text-2xl font-medium tracking-tight text-white sm:text-3xl">
                    {e.title}
                  </h3>
                  {e.note && (
                    <p className="mt-1.5 text-xs text-foreground/75 sm:text-sm">{e.note}</p>
                  )}
                </div>

                <span className="flex size-11 shrink-0 items-center justify-center rounded-full border border-white/20 bg-black/40 text-white backdrop-blur-md transition-all duration-500 group-hover:border-gold group-hover:bg-gold group-hover:text-black group-hover:scale-105">
                  <ArrowUpRight
                    aria-hidden="true"
                    className="size-4 transition-transform duration-500 group-hover:rotate-45"
                    strokeWidth={1.75}
                  />
                </span>
              </div>

              {/* 1px Inset Border */}
              <span
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 rounded-[inherit] ring-1 ring-inset ring-gold/10 transition-colors duration-500 group-hover:ring-gold/30"
              />
            </SiteLink>
          </li>
        ))}
      </ul>
    </section>
  );
}
