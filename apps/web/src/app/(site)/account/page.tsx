import type { Metadata } from "next";
import { Suspense } from "react";
import { AccountOverview } from "@/components/account/AccountOverview";
import { AccountLoading } from "@/components/account/AccountLoading";

export const metadata: Metadata = {
  title: "Your account",
  robots: { index: false, follow: false },
};

export default function Page() {
  return (
    <Suspense fallback={<AccountLoading />}>
      <AccountOverview />
    </Suspense>
  );
}
