import type { ReactNode } from "react";
import { orgFontVariables } from "@/components/org-site/fonts";

/**
 * Organization websites (/{organization}/...). They do not use the Ceylon Rewards chrome: each
 * site renders its own header and footer from its published settings (SiteShell).
 */
export default function OrganizationSiteLayout({ children }: { children: ReactNode }) {
  return <div className={orgFontVariables}>{children}</div>;
}
