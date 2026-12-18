import type { Metadata } from "next";
import { Suspense } from "react";
import { BusinessView } from "@/components/account/BusinessView";
import { AccountLoading } from "@/components/account/AccountLoading";

export const metadata: Metadata = {
  title: "Your business",
  robots: { index: false, follow: false },
};

export default function Page() {
  return (
    <Suspense fallback={<AccountLoading />}>
      <BusinessView />
    </Suspense>
  );
}
