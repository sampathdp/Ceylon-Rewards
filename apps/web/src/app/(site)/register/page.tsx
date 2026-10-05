import type { Metadata } from "next";
import { RegisterClientView } from "@/components/account/RegisterClientView";
import { pageMetadata } from "@/lib/seo";

export const metadata: Metadata = pageMetadata({
  title: "Membership Application — Join Ceylon Rewards",
  description:
    "Create your complimentary Ceylon Rewards account to receive your digital pass and enjoy exclusive island privileges.",
  path: "/register",
});

export default function RegisterPage() {
  return <RegisterClientView />;
}
