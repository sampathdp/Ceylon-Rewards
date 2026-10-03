"use client";

import { useMemo, useState } from "react";
import { Search, SlidersHorizontal } from "lucide-react";
import { PartnerCard } from "@/components/cards/PartnerCard";
import { EmptyState } from "@/components/ui/EmptyState";
import { Button } from "@/components/ui/Button";
import type { Partner } from "@/lib/data/partners";

type Props = {
  partners: Partner[];
  categories: { slug: string; name: string }[];
  districts: string[];
  initialCategory?: string;
};

const selectCls =
  "h-12 w-full appearance-none rounded-full border border-line bg-surface px-5 text-sm text-foreground outline-none transition-colors hover:border-line-strong focus:border-gold";

export function PartnerExplorer({
  partners,
  categories,
  districts,
  initialCategory = "all",
}: Props) {
  const [query, setQuery] = useState("");
  const [category, setCategory] = useState(initialCategory);
  const [district, setDistrict] = useState("all");
  const [minDiscount, setMinDiscount] = useState(0);
  const [featured, setFeatured] = useState(false);
  const [showFilters, setShowFilters] = useState(false);

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    return partners.filter((p) => {
      if (category !== "all" && p.category !== category) return false;
      if (district !== "all" && p.district !== district) return false;
      if (p.discount < minDiscount) return false;
      if (featured && !p.featured) return false;
      if (
        q &&
        ![p.name, p.location, p.district, p.category, p.description, ...p.tags].some((s) =>
          s.toLowerCase().includes(q),
        )
      )
        return false;
      return true;
    });
  }, [partners, query, category, district, minDiscount, featured]);

  const clear = () => {
    setQuery("");
    setCategory("all");
    setDistrict("all");
    setMinDiscount(0);
    setFeatured(false);
  };
  const dirty = query || category !== "all" || district !== "all" || minDiscount > 0 || featured;
  const chips = [{ slug: "all", name: "All" }, ...categories];

  return (
    <div>
      <div className="flex gap-3">
        <label className="relative block flex-1">
          <span className="sr-only">Search partners, places or experiences</span>
          <Search
            aria-hidden
            className="pointer-events-none absolute left-5 top-1/2 size-5 -translate-y-1/2 text-gold"
            strokeWidth={1.5}
          />
          <input
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            type="search"
            placeholder="Search partners, places or experiences"
            className="h-14 w-full rounded-full border border-line bg-surface pl-14 pr-6 text-base outline-none transition-colors placeholder:text-muted/70 hover:border-line-strong focus:border-gold"
          />
        </label>
        <button
          onClick={() => setShowFilters((s) => !s)}
          aria-expanded={showFilters}
          aria-controls="more-filters"
          className={`flex h-14 items-center gap-2 rounded-full border px-5 text-sm font-medium transition-colors lg:hidden ${showFilters ? "border-gold bg-gold/10 text-gold-light" : "border-line text-foreground/80"}`}
        >
          <SlidersHorizontal aria-hidden className="size-4" strokeWidth={1.5} /> Filters
        </button>
      </div>

      <div
        role="group"
        aria-label="Category"
        className="no-scrollbar -mx-5 mt-6 flex gap-2 overflow-x-auto px-5 pb-1 sm:mx-0 sm:flex-wrap sm:px-0"
      >
        {chips.map((c) => {
          const on = category === c.slug;
          return (
            <button
              key={c.slug}
              onClick={() => setCategory(c.slug)}
              aria-pressed={on}
              className={`h-11 shrink-0 rounded-full border px-5 text-sm font-medium transition-all duration-300 ${on ? "border-transparent bg-gold-gradient text-[#14110c]" : "border-line text-foreground/80 hover:border-gold hover:text-gold-light"}`}
            >
              {c.name}
            </button>
          );
        })}
      </div>

      <div
        id="more-filters"
        className={`mt-4 grid gap-3 sm:grid-cols-3 lg:grid ${showFilters ? "grid" : "hidden"} lg:grid-cols-[1fr_1fr_auto]`}
      >
        <label>
          <span className="sr-only">District</span>
          <select
            value={district}
            onChange={(e) => setDistrict(e.target.value)}
            className={selectCls}
          >
            <option value="all">All districts</option>
            {districts.map((d) => (
              <option key={d} value={d}>
                {d}
              </option>
            ))}
          </select>
        </label>
        <label>
          <span className="sr-only">Minimum offer</span>
          <select
            value={minDiscount}
            onChange={(e) => setMinDiscount(Number(e.target.value))}
            className={selectCls}
          >
            <option value={0}>Any offer</option>
            <option value={10}>10% or more</option>
            <option value={15}>15% or more</option>
            <option value={20}>20% or more</option>
          </select>
        </label>
        <button
          onClick={() => setFeatured((f) => !f)}
          aria-pressed={featured}
          className={`h-12 rounded-full border px-6 text-sm font-medium transition-colors ${featured ? "border-gold bg-gold/10 text-gold-light" : "border-line text-foreground/80 hover:border-line-strong"}`}
        >
          Featured only
        </button>
      </div>

      <p className="mt-10 text-xs uppercase tracking-[0.24em] text-muted" aria-live="polite">
        {filtered.length} {filtered.length === 1 ? "place" : "places"}
      </p>

      <div className="mt-6">
        {filtered.length === 0 ? (
          <EmptyState
            title="No places matched your search."
            description="Try another category or location."
            action={<Button onClick={clear}>Clear Filters</Button>}
          />
        ) : (
          <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {filtered.map((p, i) => (
              <PartnerCard key={p.id} partner={p} priority={i < 3} />
            ))}
          </div>
        )}
      </div>
      {dirty && filtered.length > 0 && (
        <div className="mt-10 text-center">
          <Button variant="ghost" onClick={clear}>
            Clear Filters
          </Button>
        </div>
      )}
    </div>
  );
}
