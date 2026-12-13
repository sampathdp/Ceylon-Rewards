import { apiFetch } from "@/lib/api/client";
import type { ApiOffer, ApiPartner, PageMeta } from "@/lib/api/public";
import type { Site, SiteMembership, SitePage, SiteSummary } from "./types";

/**
 * Readers for published organization websites (`/public/sites/*`). The API answers 404 for a
 * draft, suspended or unknown website; callers show "not found" for any failure.
 */

const site = (slug: string) => `/public/sites/${encodeURIComponent(slug)}`;

export async function getSite(slug: string): Promise<Site> {
  return (await apiFetch<{ data: Site }>(site(slug))).data;
}

export async function getSitePage(slug: string, page: string): Promise<SitePage> {
  return (await apiFetch<{ data: SitePage }>(`${site(slug)}/pages/${encodeURIComponent(page)}`))
    .data;
}

export async function getSiteMembership(slug: string): Promise<SiteMembership> {
  return (await apiFetch<{ data: SiteMembership }>(`${site(slug)}/membership`)).data;
}

type Catalogue = { featured?: boolean; perPage?: number; q?: string };

function catalogueQuery({ featured, perPage, q }: Catalogue): string {
  const params = new URLSearchParams();
  if (featured) params.set("featured", "1");
  if (perPage) params.set("per_page", String(perPage));
  if (q) params.set("q", q);
  const s = params.toString();
  return s ? `?${s}` : "";
}

export async function getSitePartners(slug: string, query: Catalogue = {}) {
  return apiFetch<{ data: ApiPartner[]; meta: PageMeta }>(
    `${site(slug)}/partners${catalogueQuery(query)}`,
  );
}

export async function getSiteOffers(slug: string, query: Catalogue = {}) {
  return apiFetch<{ data: ApiOffer[]; meta: PageMeta }>(
    `${site(slug)}/offers${catalogueQuery(query)}`,
  );
}

/** Published websites and their published pages, for the sitemap. */
export async function listSites(): Promise<SiteSummary[]> {
  return (await apiFetch<{ data: SiteSummary[] }>("/public/sites")).data;
}
