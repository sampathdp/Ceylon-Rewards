/**
 * Top-level paths an organization website may never use as its slug, because a global page, a
 * static asset folder or the API lives there. Mirrors `reserved_slugs` in
 * apps/api/config/organizations.php (the API enforces it); tests on both sides fail if they drift.
 */
export const RESERVED_SLUGS = [
  "_",
  "_next",
  "about",
  "account",
  "admin",
  "api",
  "app",
  "assets",
  "backend",
  "become-a-partner",
  "blog",
  "brand",
  "categories",
  "ceylon-rewards",
  "contact",
  "dashboard",
  "favicon-ico",
  "forgot-password",
  "help",
  "home",
  "how-it-works",
  "images",
  "index",
  "login",
  "logout",
  "media",
  "mediapipe",
  "membership",
  "news",
  "offers",
  "org",
  "organization",
  "organizations",
  "partners",
  "preview",
  "privacy",
  "public",
  "register",
  "reset-password",
  "robots-txt",
  "search",
  "settings",
  "signin",
  "signup",
  "sitemap",
  "sitemap-xml",
  "static",
  "storage",
  "support",
  "terms",
  "verify",
  "www",
] as const;

/** Organization slugs: lowercase words joined by single hyphens (same rule as the API). */
export const SLUG_PATTERN = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;

export function isReservedSlug(slug: string): boolean {
  return (RESERVED_SLUGS as readonly string[]).includes(slug.toLowerCase());
}

/** Could `slug` be an organization website address? (Format only; the API decides if it exists.) */
export function isOrganizationSlug(slug: string): boolean {
  return slug.length >= 3 && slug.length <= 60 && SLUG_PATTERN.test(slug) && !isReservedSlug(slug);
}
