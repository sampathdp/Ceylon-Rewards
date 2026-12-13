import type { Metadata } from "next";
import { Suspense } from "react";
import { AdminBoot } from "@/admin/components/shell/AdminBoot";
import { AdminThemeScript } from "@/admin/components/shell/AdminThemeScript";

export const metadata: Metadata = {
  title: { default: "Ceylon Rewards Admin", template: "%s | Ceylon Rewards Admin" },
  // The admin panel must never be indexed (SECURITY-ARCHITECTURE §8).
  robots: { index: false, follow: false, nocache: true },
};

/**
 * The admin panel: same domain as the site, under /admin, with its own look (see .admin-theme in
 * globals.css). It is a static page set that talks to the Laravel API from the browser.
 */
export default function AdminLayout({ children }: { children: React.ReactNode }) {
  return (
    <div className="admin-theme min-h-dvh" suppressHydrationWarning>
      <AdminThemeScript />
      <AdminBoot />
      <Suspense fallback={null}>{children}</Suspense>
    </div>
  );
}
