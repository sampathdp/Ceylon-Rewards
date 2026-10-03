import type { MetadataRoute } from "next";
import { site } from "@/lib/data/site";
import { activePartners } from "@/lib/data/partners";
import { categories } from "@/lib/data/categories";

export const dynamic = "force-static";

export default function sitemap(): MetadataRoute.Sitemap {
  const staticPaths = [
    "",
    "/partners",
    "/offers",
    "/membership",
    "/about",
    "/contact",
    "/become-a-partner",
    "/terms",
    "/privacy",
  ];
  return [
    ...staticPaths.map((p) => ({
      url: `${site.url}${p}`,
      changeFrequency: "weekly" as const,
      priority: p === "" ? 1 : 0.7,
    })),
    ...categories.map((c) => ({ url: `${site.url}/categories/${c.slug}`, priority: 0.6 })),
    ...activePartners().map((p) => ({ url: `${site.url}/partners/${p.slug}`, priority: 0.6 })),
  ];
}
