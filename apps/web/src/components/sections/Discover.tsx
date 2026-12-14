"use client";

import { Container } from "@/components/ui/Container";
import {
  SectionHeading,
  TwoTone,
  withCopy,
  type SectionCopy,
} from "@/components/ui/SectionHeading";
import { Reveal } from "@/components/ui/Reveal";
import { CategoryTile } from "@/components/cards/CategoryTile";
import { getCategories, orFallback } from "@/lib/api/public";
import { toCategory } from "@/lib/data/categories";
import { useApi } from "@/lib/api/use-api";
import { SectionSkeleton } from "@/components/sections/SectionSkeleton";

/** Desktop placement (12-col grid, 260px rows). Mobile: 2-col mosaic. */
const layout: Record<string, string> = {
  restaurants: "col-span-2 h-72 lg:col-span-7 lg:h-auto lg:row-span-1",
  hotels: "col-span-1 h-80 lg:col-span-5 lg:h-auto lg:row-span-2",
  spas: "col-span-1 h-64 lg:col-span-3 lg:h-auto",
  salons: "col-span-2 h-64 lg:col-span-4 lg:h-auto",
  cafes: "col-span-1 h-80 lg:col-span-4 lg:h-auto lg:row-span-2",
  shopping: "col-span-2 h-72 lg:col-span-8 lg:h-auto",
  experiences: "col-span-1 h-64 lg:col-span-4 lg:h-auto",
  entertainment: "col-span-1 h-64 lg:col-span-4 lg:h-auto",
};
const fallbackLayout = "col-span-1 h-64 lg:col-span-4 lg:h-auto";

const DEFAULTS = {
  eyebrow: "Discover",
  heading: "Discover places",
  accent: "worth knowing.",
  intro:
    "From candle-lit tables to clifftop retreats, a curated island of places that reward you for visiting.",
};

export function Discover({ content }: { content?: SectionCopy }) {
  const c = withCopy(DEFAULTS, content);
  const { data } = useApi(() => orFallback(getCategories(), [], "categories"), "categories");
  if (!data) return <SectionSkeleton />;
  const categories = data.map(toCategory);
  if (categories.length === 0) return null;

  return (
    <section className="py-24 sm:py-32">
      <Container>
        <SectionHeading
          eyebrow={c.eyebrow}
          title={<TwoTone heading={c.heading} accent={c.accent} />}
          description={c.intro}
        />
        <ul className="mt-14 grid grid-cols-2 gap-3 sm:gap-4 lg:auto-rows-[260px] lg:grid-cols-12 lg:gap-5">
          {categories.map((c, i) => (
            <Reveal
              as="li"
              key={c.slug}
              delay={(i % 3) * 0.06}
              className={`${layout[c.slug] ?? fallbackLayout} relative`}
            >
              <CategoryTile
                category={c}
                index={i}
                className="size-full"
                sizes={
                  c.shape === "landscape"
                    ? "(min-width:1024px) 60vw, 100vw"
                    : "(min-width:1024px) 33vw, 50vw"
                }
              />
            </Reveal>
          ))}
        </ul>
      </Container>
    </section>
  );
}
