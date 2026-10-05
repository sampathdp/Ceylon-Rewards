import type { MetadataRoute } from "next";
import { site } from "@/lib/data/site";

export const dynamic = "force-static";

export default function robots(): MetadataRoute.Robots {
  return {
    // Signed-in and sign-in pages are private; nothing else is.
    rules: {
      userAgent: "*",
      allow: "/",
      disallow: ["/account", "/login", "/forgot-password", "/reset-password", "/verify", "/api/"],
    },
    sitemap: `${site.url}/sitemap.xml`,
  };
}
