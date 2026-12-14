import type { Metadata } from "next";
import { OrganizationChooser } from "@/components/account/OrganizationChooser";

export const metadata: Metadata = {
  title: "Choose an organization",
  robots: { index: false, follow: false },
};

export default function Page() {
  return <OrganizationChooser />;
}
