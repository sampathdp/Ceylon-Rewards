import { apiFetch } from "./client";
import { ApiError } from "./errors";

/**
 * Readers for the public API (`/public/*`), called from the browser (and at build time for slugs). The only place the website
 * fetches catalogue data. The site is a static export, so pages load this data after they open;
 * the `next` cache hints only matter if the site is later served by a Node server (ADR-0009).
 *
 * Shapes are hand-written until `packages/types` is generated from the OpenAPI spec
 * (ADR-0011); they mirror the API's public resources and docs/api/ENDPOINTS.md.
 */

export type ApiImage = {
  url: string | null;
  width: number | null;
  height: number | null;
  alt: string | null;
};

export type ApiDiscount = {
  id: string;
  title: string;
  description: string | null;
  type: "percentage" | "fixed_amount" | "custom_benefit";
  percent: number | null;
  fixed: { amount: number; currency: string } | null;
  benefit: string | null;
  ends_at: string | null;
};

export type ApiPartner = {
  id: string;
  slug: string;
  name: string;
  description: string | null;
  website_url: string | null;
  is_featured: boolean;
  logo?: ApiImage | null;
  cover?: ApiImage | null;
  categories?: { slug: string; name: string; is_primary: boolean }[];
  discounts?: ApiDiscount[];
  locations?: {
    id: string;
    name: string;
    address_line: string | null;
    city: string | null;
    district: { slug: string; name: string };
    latitude: string | null;
    longitude: string | null;
    phone: string | null;
    is_primary: boolean;
    hours?: { weekday: number; opens_at: string; closes_at: string }[];
  }[];
};

export type ApiOffer = {
  id: string;
  title: string;
  summary: string | null;
  description: string | null;
  cta_label: string | null;
  cta_url: string | null;
  is_featured: boolean;
  starts_at: string;
  ends_at: string | null;
  partner?: {
    slug: string;
    name: string;
    cover: ApiImage | null;
    categories: { slug: string; name: string }[];
  };
  discount?: ApiDiscount | null;
};

export type ApiCategory = {
  id: string;
  slug: string;
  name: string;
  description: string | null;
  icon_key: string | null;
  partners_count: number;
};

export type ApiDistrict = { slug: string; name: string };

export type ApiPlan = {
  id: string;
  code: string;
  name: string;
  description: string | null;
  duration_months: number;
  price: { amount: number; currency: string };
  benefits?: string[];
};

export type PageMeta = { current_page: number; last_page: number; per_page: number; total: number };
export type Paged<T> = { items: T[]; meta: PageMeta };

type Query = Record<string, string | number | boolean | null | undefined>;

const REVALIDATE_SECONDS = 60;
// Next caches build-time fetches across local builds. A fresh URL for each export makes a
// failed catalogue API visible even when the previous export populated the fetch cache.
const STATIC_BUILD_STAMP =
  process.env.STATIC_EXPORT === "1" && typeof window === "undefined" ? String(Date.now()) : null;

function qs(query: Query): string {
  const params = new URLSearchParams();
  for (const [key, value] of Object.entries(query)) {
    if (value !== undefined && value !== null && value !== "") params.set(key, String(value));
  }
  if (STATIC_BUILD_STAMP) params.set("_export_build", STATIC_BUILD_STAMP);
  const s = params.toString();
  return s ? `?${s}` : "";
}

async function read<T>(path: string, query: Query, tag: string): Promise<T> {
  return apiFetch<T>(`${path}${qs(query)}`, {
    next: { revalidate: REVALIDATE_SECONDS, tags: [tag] },
  });
}

async function readPage<T>(path: string, query: Query, tag: string): Promise<Paged<T>> {
  const body = await read<{ data: T[]; meta: PageMeta }>(path, query, tag);
  return { items: body.data, meta: body.meta };
}

export type PartnerQuery = {
  q?: string;
  category?: string;
  district?: string;
  featured?: boolean;
  page?: number;
  perPage?: number;
};

export const getPartners = (q: PartnerQuery = {}) =>
  readPage<ApiPartner>(
    "/public/partners",
    {
      q: q.q,
      category: q.category,
      district: q.district,
      featured: q.featured ? 1 : undefined,
      page: q.page,
      per_page: q.perPage,
    },
    "partners",
  );

/** One active partner, or null when it does not exist (or is not public). Other failures throw. */
export async function getPartner(slug: string): Promise<ApiPartner | null> {
  try {
    const body = await read<{ data: ApiPartner }>(
      `/public/partners/${encodeURIComponent(slug)}`,
      {},
      "partners",
    );
    return body.data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) return null;
    throw error;
  }
}

export const getOffers = (
  q: { featured?: boolean; partner?: string; page?: number; perPage?: number } = {},
) =>
  readPage<ApiOffer>(
    "/public/offers",
    { featured: q.featured ? 1 : undefined, partner: q.partner, page: q.page, per_page: q.perPage },
    "offers",
  );

export const getCategories = async () =>
  (await read<{ data: ApiCategory[] }>("/public/categories", {}, "categories")).data;

export const getDistricts = async () =>
  (await read<{ data: ApiDistrict[] }>("/public/districts", {}, "partners")).data;

/** Every district, for address forms (`getDistricts` only lists those with partners). */
export const getAllDistricts = async () =>
  (await read<{ data: ApiDistrict[] }>("/public/districts", { all: 1 }, "partners")).data;

export const getPlans = async () =>
  (await read<{ data: ApiPlan[] }>("/public/membership-plans", {}, "plans")).data;

/**
 * For optional page sections: a failed API call must not take the whole page down.
 * Returns the fallback and logs a line without the response body.
 */
export async function orFallback<T>(work: Promise<T>, fallback: T, what: string): Promise<T> {
  try {
    return await work;
  } catch (error) {
    const detail =
      error instanceof ApiError ? `${error.status} ${error.code}` : (error as Error).message;
    console.error(`[api] ${what} unavailable: ${detail}`);
    return fallback;
  }
}
