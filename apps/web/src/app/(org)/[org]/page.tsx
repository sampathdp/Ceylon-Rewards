import type { Metadata } from "next";
import { OrgSiteView } from "@/components/org-site/OrgSiteView";

/**
 * Home page of an organization website. The static export builds only the `_` placeholder; the
 * host serves it for every organization address (public/.htaccess) and the page loads the
 * published website from the API in the browser.
 */
export function generateStaticParams() {
  return [{ org: "_" }];
}

export const metadata: Metadata = {
  title: { absolute: "Membership website" },
  description: "A membership website powered by Ceylon Rewards.",
};

export default function OrganizationHomePage() {
  return <OrgSiteView />;
}
