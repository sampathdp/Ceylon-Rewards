import type { MetadataRoute } from "next";
import { site } from "@/lib/data/site";
import { getCategories, getPartners, orFallback } from "@/lib/api/public";

// Built with the site (static export), so it lists the partners that exist at deploy time. If the API is
// unreachable the sitemap still lists the fixed pages.
export const dynamic = "force-static";

const MAX_PAGES = 20; // 20 x 50 partners: far beyond the real directory, but bounded.

async function partnerSlugs(): Promise<string[]> {
  const slugs: string[] = [];
  for (let page = 1; page <= MAX_PAGES; page++) {
    const result = await orFallback(getPartners({ page, perPage: 50 }), null, "sitemap partners");
    if (!result) break;
    slugs.push(...result.items.map((p) => p.slug));
    if (page >= result.meta.last_page) break;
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
  const [categories, slugs] = await Promise.all([
    orFallback(getCategories(), [], "sitemap categories"),
    partnerSlugs(),
  ]);

  return [
    ...staticPaths.map((p) => ({
      url: `${site.url}${p}`,
      changeFrequency: "weekly" as const,
      priority: p === "" ? 1 : 0.7,
    })),
    ...categories.map((c) => ({ url: `${site.url}/categories/${c.slug}`, priority: 0.6 })),
    ...slugs.map((slug) => ({ url: `${site.url}/partners/${slug}`, priority: 0.6 })),
  ];
}
