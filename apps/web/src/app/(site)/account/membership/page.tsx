import type { Metadata } from "next";
import { MembershipView } from "@/components/account/MembershipView";

export const metadata: Metadata = {
  title: "Your membership",
  robots: { index: false, follow: false },
};

export default function Page() {
  return <MembershipView />;
}
