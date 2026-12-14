"use client";

import { useCallback } from "react";
import { useRouter } from "next/navigation";
import { CHOOSE_ORGANIZATION_PATH, type Destination } from "./org-routing";

/**
 * Follows a destination from `resolveDestination`. Organization websites are opened with a
 * full page load (they are rendered client-side from a static placeholder route); the other
 * pages use the router. `fallback` is where "default" goes; null stays on the current page.
 */
export function useGoToDestination(): (destination: Destination, fallback: string | null) => void {
  const router = useRouter();
  return useCallback(
    (destination, fallback) => {
      if (destination.kind === "organization") window.location.assign(destination.href);
      else if (destination.kind === "choose") router.replace(CHOOSE_ORGANIZATION_PATH);
      else if (fallback) router.replace(fallback);
    },
    [router],
  );
}
