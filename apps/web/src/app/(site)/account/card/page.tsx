import type { Metadata } from "next";
import { CardView } from "@/components/account/CardView";

export const metadata: Metadata = {
  title: "Your card",
  robots: { index: false, follow: false },
};

export default function Page() {
  return <CardView />;
}
