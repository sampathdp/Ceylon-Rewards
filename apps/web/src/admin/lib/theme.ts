"use client";

import { useSyncExternalStore } from "react";

export type AdminTheme = "dark" | "light";

const KEY = "ceylon-admin-theme";
const listeners = new Set<() => void>();

/**
 * Runs before first paint (see AdminThemeScript): reads the saved choice and marks the panel's
 * wrapper, so a light-mode admin never sees a dark flash on a full page load.
 */
export const THEME_BOOT_SCRIPT = `try{var t=localStorage.getItem("${KEY}");if(t==="light"||t==="dark"){var s=document.currentScript;if(s&&s.parentElement)s.parentElement.setAttribute("data-theme",t)}}catch(e){}`;

function wrapper(): HTMLElement | null {
  return typeof document === "undefined"
    ? null
    : document.querySelector<HTMLElement>(".admin-theme");
}

function read(): AdminTheme {
  const el = wrapper();
  return el?.dataset.theme === "light" ? "light" : "dark";
}

/** Re-applies the saved theme; covers client-side navigation into /admin, where the boot script does not run. */
export function applyStoredTheme(): void {
  try {
    const saved = localStorage.getItem(KEY);
    if (saved === "light" || saved === "dark") setTheme(saved, false);
  } catch {
    /* storage unavailable: keep the default */
  }
}

export function setTheme(theme: AdminTheme, persist = true): void {
  const el = wrapper();
  if (el) el.dataset.theme = theme;
  if (persist) {
    try {
      localStorage.setItem(KEY, theme);
    } catch {
      /* storage unavailable: the choice lasts for this page only */
    }
  }
  listeners.forEach((listener) => listener());
}

export function useAdminTheme(): AdminTheme {
  return useSyncExternalStore(
    (listener) => {
      listeners.add(listener);
      return () => listeners.delete(listener);
    },
    read,
    () => "dark",
  );
}
