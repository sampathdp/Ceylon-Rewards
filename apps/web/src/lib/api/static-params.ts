/**
 * Dynamic routes (`/partners/[slug]`, `/categories/[slug]`) in the static export.
 *
 * The export can only contain the slugs that exist when it is built. `_` is a placeholder page
 * that renders from the address in the browser; the host's .htaccess serves it for any slug
 * that has no page of its own, so a partner added after the build still works.
 */
export const PLACEHOLDER_SLUG = "_";

/** Slugs known at build time, plus the placeholder. A build with the API down still succeeds. */
export async function slugParams(load: () => Promise<string[]>): Promise<{ slug: string }[]> {
  const slugs = await load().catch((error: unknown) => {
    console.warn(`[build] could not list slugs: ${(error as Error).message}`);
    return [] as string[];
  });
  return [...new Set([PLACEHOLDER_SLUG, ...slugs])].map((slug) => ({ slug }));
}
