import type { Metadata } from "next";
import { OrgSiteView } from "@/components/org-site/OrgSiteView";

/** Any other page of an organization website (/{organization}/{page}); see ../page.tsx. */
export function generateStaticParams() {
  return [{ org: "_", page: "_" }];
}

export const metadata: Metadata = {
  title: { absolute: "Membership website" },
  description: "A membership website powered by Ceylon Rewards.",
};

export default function OrganizationPage() {
  return <OrgSiteView />;
}
