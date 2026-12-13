"use client";

import { THEME_BOOT_SCRIPT } from "@/admin/lib/theme";

/**
 * Inline script that applies the saved light/dark choice before the first paint. It is inert
 * (text/plain) when React renders it in the browser, so it runs once, on full page loads only.
 */
export function AdminThemeScript() {
  return (
    <script
      type={typeof window === "undefined" ? "text/javascript" : "text/plain"}
      suppressHydrationWarning
      dangerouslySetInnerHTML={{ __html: THEME_BOOT_SCRIPT }}
    />
  );
}
