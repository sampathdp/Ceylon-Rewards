"use client";

import { useSyncExternalStore } from "react";

/**
 * The admin panel has no server to revalidate: after a change, everything on screen that was
 * loaded from the API is loaded again. Actions call `invalidateAdminData()` where the server
 * version called `revalidatePath()`.
 */
let version = 0;
const listeners = new Set<() => void>();

export function invalidateAdminData(): void {
  version += 1;
  listeners.forEach((listener) => listener());
}

export function useAdminDataVersion(): number {
  return useSyncExternalStore(
    (listener) => {
      listeners.add(listener);
      return () => listeners.delete(listener);
    },
    () => version,
    () => 0,
  );
}
