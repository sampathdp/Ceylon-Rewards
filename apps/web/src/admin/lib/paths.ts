/** The admin panel lives under /admin on the same domain as the public site. */
export const ADMIN_PREFIX = "/admin";

/** Where the admin panel's API calls go: always same-origin (Apache in production, a dev rewrite locally). */
export const ADMIN_API_BASE = "/api/v1";

const isAdminPath = (path: string): boolean =>
  path === ADMIN_PREFIX ||
  path.startsWith(`${ADMIN_PREFIX}/`) ||
  path.startsWith(`${ADMIN_PREFIX}?`);

/** "/cards" becomes "/admin/cards". Already-prefixed and external addresses pass through. */
export function adminHref(href: string): string {
  if (!href.startsWith("/") || href.startsWith("//") || isAdminPath(href)) return href;
  return href === "/" ? `${ADMIN_PREFIX}/` : `${ADMIN_PREFIX}${href}`;
}

/** The address inside the admin panel: "/admin/cards/" becomes "/cards", "/admin/" becomes "/". */
export function adminRoute(pathname: string): string {
  const inside = isAdminPath(pathname) ? pathname.slice(ADMIN_PREFIX.length) : pathname;
  const trimmed = inside.replace(/\/+$/, "");
  return trimmed === "" ? "/" : trimmed;
}
