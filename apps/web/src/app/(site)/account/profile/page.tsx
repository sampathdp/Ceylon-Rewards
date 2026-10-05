import type { Metadata } from "next";
import { Suspense } from "react";
import { ProfileView } from "@/components/account/ProfileView";
import { AccountLoading } from "@/components/account/AccountLoading";

export const metadata: Metadata = {
  title: "Your profile",
  robots: { index: false, follow: false },
};

export default function Page() {
  return (
    <Suspense fallback={<AccountLoading />}>
      <ProfileView />
    </Suspense>
  );
}
