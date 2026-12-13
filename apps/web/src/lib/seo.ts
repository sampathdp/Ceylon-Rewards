import type { Metadata } from "next";
import { site } from "@/lib/data/site";

type PageMeta = { title: string; description: string; path: string; image?: string };

export function pageMetadata({ title, description, path, image }: PageMeta): Metadata {
  const url = `${site.url}${path}`;
  const images = [
    { url: image ?? `${site.url}/brand/logo.png`, width: 1100, height: 1050, alt: site.name },
  ];
  return {
    title,
    description,
    alternates: { canonical: url },
    openGraph: {
      title,
      description,
      url,
      siteName: site.name,
      type: "website",
      locale: "en_LK",
      images,
    },
    twitter: { card: "summary_large_image", title, description, images: images.map((i) => i.url) },
  };
}

export const breadcrumbLd = (items: { name: string; path: string }[]) => ({
  "@context": "https://schema.org",
  "@type": "BreadcrumbList",
  itemListElement: items.map((it, i) => ({
    "@type": "ListItem",
    position: i + 1,
    name: it.name,
    item: `${site.url}${it.path}`,
  })),
});

export const organizationLd = {
  "@context": "https://schema.org",
  "@type": "Organization",
  name: site.name,
  url: site.url,
  logo: `${site.url}/brand/logo.png`,
  description: site.description,
  ...(site.email && { email: site.email }),
  sameAs: site.social.map((s) => s.href),
};
