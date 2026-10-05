"use client";

import { usePathname } from "next/navigation";

/**
 * The slug in the address bar, e.g. `/partners/the-fort-hotel/` gives `the-fort-hotel`.
 * Read from the address, not from the route params: when the host serves the `_` placeholder
 * page for a slug that was not built, the params still say `_` but the address is the real one.
 */
export function useSlug(): string {
  const parts = usePathname().split("/").filter(Boolean);
  return decodeURIComponent(parts[parts.length - 1] ?? "");
}
