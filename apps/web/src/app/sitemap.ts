import type { MetadataRoute } from "next";
import { site } from "@/lib/data/site";
import { getCategories, getPartners, orFallback } from "@/lib/api/public";
import { listSites } from "@/lib/org-site/api";

// Built with the site. A production static export must fail if the catalogue cannot be listed.
export const dynamic = "force-static";

const MAX_PAGES = 20; // 20 x 50 partners: far beyond the real directory, but bounded.

async function partnerSlugs(): Promise<string[]> {
  const slugs: string[] = [];
  for (let page = 1; page <= MAX_PAGES; page++) {
    const result =
      process.env.STATIC_EXPORT === "1"
        ? await getPartners({ page, perPage: 50 })
        : await orFallback(getPartners({ page, perPage: 50 }), null, "sitemap partners");
    if (!result) break;
    slugs.push(...result.items.map((p) => p.slug));
    if (page >= result.meta.last_page) break;
    if (page === MAX_PAGES && process.env.STATIC_EXPORT === "1") {
      throw new Error("Partner sitemap exceeds the configured page limit.");
    }
  }
  return slugs;
}

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const staticPaths = [
    "",
    "/partners",
    "/offers",
    "/membership",
    "/how-it-works",
    "/about",
    "/contact",
    "/become-a-partner",
    "/terms",
    "/privacy",
  ];
  const [categories, slugs, sites] = await Promise.all([
    process.env.STATIC_EXPORT === "1"
      ? getCategories()
      : orFallback(getCategories(), [], "sitemap categories"),
    partnerSlugs(),
    // Published organization websites. A sitemap without them is still valid, so a failure here
    // never blocks the export; they are added on the next build.
    orFallback(listSites(), [], "sitemap organization sites"),
  ]);

  return [
    ...staticPaths.map((p) => ({
      url: `${site.url}${p}`,
      changeFrequency: "weekly" as const,
      priority: p === "" ? 1 : 0.7,
    })),
    ...categories.map((c) => ({ url: `${site.url}/categories/${c.slug}`, priority: 0.6 })),
    ...slugs.map((slug) => ({ url: `${site.url}/partners/${slug}`, priority: 0.6 })),
    ...sites.flatMap((s) =>
      s.pages.map((p) => ({
        url: `${site.url}${p.path}`,
        lastModified: p.updated_at ?? undefined,
        priority: p.path === `/${s.slug}` ? 0.6 : 0.5,
      })),
    ),
  ];
}
