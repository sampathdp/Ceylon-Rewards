"use client";

import { useEffect, useRef, useState, useTransition } from "react";
import { usePathname, useRouter, useSearchParams } from "next/navigation";
import { Search, SlidersHorizontal } from "lucide-react";

type Props = {
  categories: { slug: string; name: string }[];
  districts: { slug: string; name: string }[];
  /** Pin a category (the /categories/[slug] pages): hides the category chips. */
  lockedCategory?: string;
};

const selectCls =
  "h-12 w-full appearance-none rounded-full border border-line bg-surface px-5 text-sm text-foreground outline-none transition-colors hover:border-line-strong focus:border-gold";

/**
 * The directory's filters. The URL is the state (`?q=&category=&district=&featured=`),
 * so the server renders every result, filtered pages are shareable and indexable,
 * and the back button works. This component only edits the URL.
 */
export function PartnerFilters({ categories, districts, lockedCategory }: Props) {
  const router = useRouter();
  const pathname = usePathname();
  const params = useSearchParams();
  const [pending, startTransition] = useTransition();
  const [showFilters, setShowFilters] = useState(false);
  const [query, setQuery] = useState(params.get("q") ?? "");
  const debounce = useRef<ReturnType<typeof setTimeout>>(undefined);

  const category = lockedCategory ?? params.get("category") ?? "all";
  const district = params.get("district") ?? "all";
  const featured = params.get("featured") === "1";
  const dirty =
    Boolean(params.get("q")) ||
    district !== "all" ||
    featured ||
    (!lockedCategory && category !== "all");

  function update(changes: Record<string, string | null>) {
    const next = new URLSearchParams(params.toString());
    for (const [key, value] of Object.entries(changes)) {
      if (value === null || value === "" || value === "all") next.delete(key);
      else next.set(key, value);
    }
    next.delete("page"); // any filter change starts again from the first page
    const s = next.toString();
    startTransition(() => router.push(s ? `${pathname}?${s}` : pathname, { scroll: false }));
  }

  // Search as you type, but only after a pause and only for terms the API accepts (3+ characters).
  useEffect(() => {
    const current = params.get("q") ?? "";
    const term = query.trim();
    if (term === current || (term.length > 0 && term.length < 3)) return;
    debounce.current = setTimeout(() => update({ q: term }), 400);
    return () => clearTimeout(debounce.current);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [query]);

  const chips = [{ slug: "all", name: "All" }, ...categories];

  return (
    <div role="search" aria-label="Filter partners" aria-busy={pending}>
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
            minLength={3}
            placeholder="Search partners, places or experiences"
            className="h-14 w-full rounded-full border border-line bg-surface pl-14 pr-6 text-base outline-none transition-colors placeholder:text-muted/70 hover:border-line-strong focus:border-gold"
          />
        </label>
        <button
          type="button"
          onClick={() => setShowFilters((s) => !s)}
          aria-expanded={showFilters}
          aria-controls="more-filters"
          className={`flex h-14 items-center gap-2 rounded-full border px-5 text-sm font-medium transition-colors lg:hidden ${showFilters ? "border-gold bg-gold/10 text-gold-light" : "border-line text-foreground/80"}`}
        >
          <SlidersHorizontal aria-hidden className="size-4" strokeWidth={1.5} /> Filters
        </button>
      </div>
      {query.trim().length > 0 && query.trim().length < 3 && (
        <p className="mt-2 pl-5 text-xs text-muted">Type at least 3 characters to search.</p>
      )}

      {!lockedCategory && categories.length > 0 && (
        <div
          role="group"
          aria-label="Category"
          className="no-scrollbar -mx-5 mt-4 flex gap-2 overflow-x-auto px-5 pb-1 sm:mx-0 sm:flex-wrap sm:px-0"
        >
          {chips.map((c) => {
            const on = category === c.slug;
            return (
              <button
                type="button"
                key={c.slug}
                onClick={() => update({ category: c.slug })}
                aria-pressed={on}
                className={`h-11 shrink-0 rounded-full border px-5 text-sm font-medium transition-all duration-300 ${on ? "border-transparent bg-gold-gradient text-[#14110c]" : "border-line text-foreground/80 hover:border-gold hover:text-gold-light"}`}
              >
                {c.name}
              </button>
            );
          })}
        </div>
      )}

      <div
        id="more-filters"
        className={`mt-4 gap-3 sm:grid-cols-2 lg:grid lg:grid-cols-[1fr_auto] ${showFilters ? "grid" : "hidden"}`}
      >
        <label>
          <span className="sr-only">District</span>
          <select
            value={district}
            onChange={(e) => update({ district: e.target.value })}
            className={selectCls}
          >
            <option value="all">All districts</option>
            {districts.map((d) => (
              <option key={d.slug} value={d.slug}>
                {d.name}
              </option>
            ))}
          </select>
        </label>
        <button
          type="button"
          onClick={() => update({ featured: featured ? null : "1" })}
          aria-pressed={featured}
          className={`h-12 rounded-full border px-6 text-sm font-medium transition-colors ${featured ? "border-gold bg-gold/10 text-gold-light" : "border-line text-foreground/80 hover:border-line-strong"}`}
        >
          Featured only
        </button>
      </div>

      {dirty && (
        <button
          type="button"
          onClick={() => {
            setQuery("");
            startTransition(() => router.push(pathname, { scroll: false }));
          }}
          className="mt-5 text-sm text-gold-light underline underline-offset-4 hover:text-white"
        >
          Clear filters
        </button>
      )}
    </div>
  );
}
