"use client";

import { Suspense } from "react";
import { useSearchParams } from "next/navigation";
import { PartnerCard } from "@/components/cards/PartnerCard";
import { EmptyState } from "@/components/ui/EmptyState";
import { Button } from "@/components/ui/Button";
import { PartnerFilters } from "@/components/partners/PartnerFilters";
import { Pagination } from "@/components/partners/Pagination";
import { getCategories, getDistricts, getPartners, orFallback } from "@/lib/api/public";
import { ApiError } from "@/lib/api/errors";
import { mapPartner } from "@/lib/data/partners";
import { useApi } from "@/lib/api/use-api";
import { PartnerGridSkeleton } from "@/components/ui/Skeleton";

type DirectoryParams = {
  q?: string;
  category?: string;
  district?: string;
  featured?: string;
  page?: string;
};

type Props = {
  basePath: string;
  /** Pin a category (category pages). */
  lockedCategory?: string;
};

const SLUG = /^[a-z0-9-]{1,80}$/;

/** Query values come from the URL, so they are untrusted: anything malformed is ignored, never forwarded. */
function clean(params: DirectoryParams) {
  const page = Number.parseInt(params.page ?? "1", 10);
  const q = params.q?.trim();
  return {
    q: q && q.length >= 3 ? q.slice(0, 100) : undefined,
    category: params.category && SLUG.test(params.category) ? params.category : undefined,
    district: params.district && SLUG.test(params.district) ? params.district : undefined,
    featured: params.featured === "1",
    page: Number.isInteger(page) && page > 0 && page < 10000 ? page : 1,
  };
}

type Result = { page: Awaited<ReturnType<typeof getPartners>> | null; outage: boolean };

/**
 * The partner list with its filters, loaded in the browser from the URL's query string.
 * A failed API call shows a retryable message, not a crashed page.
 */
export function PartnerDirectory({ basePath, lockedCategory }: Props) {
  const search = useSearchParams();
  const f = clean(Object.fromEntries(search.entries()));
  const category = lockedCategory ?? f.category;
  const key = `directory|${category ?? ""}|${f.q ?? ""}|${f.district ?? ""}|${f.featured}|${f.page}`;

  const { data: lists } = useApi(
    () =>
      Promise.all([
        orFallback(getCategories(), [], "categories"),
        orFallback(getDistricts(), [], "districts"),
      ]),
    "directory-filters",
  );

  const { data: result, loading } = useApi<Result>(async () => {
    try {
      const page = await getPartners({
        q: f.q,
        category,
        district: f.district,
        featured: f.featured,
        page: f.page,
        perPage: 12,
      });
      return { page, outage: false };
    } catch (error) {
      // An out-of-range filter is a 422 from the API; treat it as "no results", not an outage.
      if (error instanceof ApiError && error.status === 422) return { page: null, outage: false };
      console.error(`[api] partner directory unavailable: ${(error as Error).message}`);
      return { page: null, outage: true };
    }
  }, key);

  const [categories, districts] = lists ?? [[], []];
  const page = result?.page ?? null;
  const items = page?.items.map(mapPartner) ?? [];
  const total = page?.meta.total ?? 0;
  const keep = {
    q: f.q,
    category: lockedCategory ? undefined : category,
    district: f.district,
    featured: f.featured ? "1" : undefined,
  };

  return (
    <div>
      <Suspense fallback={null}>
        <PartnerFilters
          categories={categories.map(({ slug, name }) => ({ slug, name }))}
          districts={districts}
          lockedCategory={lockedCategory}
        />
      </Suspense>

      {loading || !result ? (
        <div className="mt-8" aria-busy="true">
          <PartnerGridSkeleton />
        </div>
      ) : result.outage ? (
        <div className="mt-8">
          <EmptyState
            title="We couldn't load our partners."
            description="This is on our side. Please try again in a moment."
            action={<Button href={basePath}>Try again</Button>}
          />
        </div>
      ) : (
        <>
          <p
            className="mt-5 text-xs font-semibold uppercase tracking-[0.24em] text-muted"
            aria-live="polite"
          >
            {total} {total === 1 ? "place" : "places"}
          </p>

          <div className="mt-4">
            {items.length === 0 ? (
              <EmptyState
                title="No places matched your search."
                description="Try another category or location."
                action={<Button href={basePath}>Clear Filters</Button>}
              />
            ) : (
              <ul className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                {items.map((p, i) => (
                  <li key={p.id}>
                    <PartnerCard partner={p} priority={i < 3} />
                  </li>
                ))}
              </ul>
            )}
          </div>

          {page && <Pagination meta={page.meta} basePath={basePath} params={keep} />}
        </>
      )}
    </div>
  );
}
