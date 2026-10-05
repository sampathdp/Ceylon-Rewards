import { images } from "@/lib/images";
import type { ApiCategory } from "@/lib/api/public";

/**
 * Category view model: the API supplies identity (slug, name, description, count);
 * everything visual (tagline, photography, grid shape) is design and lives here,
 * keyed by slug. A category the design has not met yet still renders, with defaults.
 */
export type Category = {
  slug: string;
  name: string;
  tagline: string;
  description: string;
  image: string;
  partnersCount: number;
  /** Editorial grid shape on the homepage */
  shape: "landscape" | "portrait" | "square";
};

type Look = { tagline: string; images: string[]; shape: Category["shape"] };

const looks: Record<string, Look> = {
  restaurants: {
    tagline: "Great food. Greater moments.",
    images: [images.restaurants, images.restaurants2, images.restaurants3],
    shape: "landscape",
  },
  hotels: {
    tagline: "Stay somewhere worth remembering.",
    images: [images.hotels, images.hotels2, images.hotels3],
    shape: "portrait",
  },
  spas: {
    tagline: "Take time for you.",
    images: [images.spas, images.spas2, images.spas3],
    shape: "square",
  },
  salons: {
    tagline: "Look good. Feel even better.",
    images: [images.salons, images.salons2],
    shape: "square",
  },
  cafes: {
    tagline: "Slow mornings, better coffee.",
    images: [images.cafes, images.cafes2],
    shape: "portrait",
  },
  shopping: {
    tagline: "Your favourites for less.",
    images: [images.shopping, images.shopping2],
    shape: "landscape",
  },
  experiences: {
    tagline: "Leave the usual behind.",
    images: [images.experiences, images.experiences2, images.beach],
    shape: "landscape",
  },
  entertainment: {
    tagline: "Evenings, elevated.",
    images: [images.entertainment, images.lounge],
    shape: "square",
  },
};

const defaultLook: Look = {
  tagline: "Privileges worth discovering.",
  images: [images.about, images.about2],
  shape: "square",
};

/** Stable pick: the same seed always gets the same photograph, so pages do not shuffle between renders. */
export function pickImage(list: string[], seed: string): string {
  let h = 0;
  for (const ch of seed) h = (h * 31 + ch.charCodeAt(0)) >>> 0;
  return list[h % list.length];
}

/** Fallback cover for a partner or offer without an uploaded image. */
export function fallbackCover(categorySlug: string | undefined, seed: string): string {
  return pickImage((looks[categorySlug ?? ""] ?? defaultLook).images, seed);
}

export function toCategory(c: ApiCategory): Category {
  const look = looks[c.slug] ?? defaultLook;
  return {
    slug: c.slug,
    name: c.name,
    tagline: look.tagline,
    description: c.description ?? look.tagline,
    image: look.images[0],
    partnersCount: c.partners_count,
    shape: look.shape,
  };
}
