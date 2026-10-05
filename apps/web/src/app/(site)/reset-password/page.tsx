import type { Metadata } from "next";
import { Suspense } from "react";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { ResetPasswordPanel } from "@/components/account/ResetPasswordPanel";

export const metadata: Metadata = {
  title: "Choose a new password",
  // The link carries a secret token: never index it, never send it onward in a Referer header.
  robots: { index: false, follow: false },
  referrer: "no-referrer",
};

export default function ResetPasswordPage() {
  return (
    <>
      <PageHero
        eyebrow="Members"
        title={
          <>
            Choose a new <Serif>password.</Serif>
          </>
        }
        crumbs={[{ name: "Reset password", path: "/reset-password" }]}
      />
      <Container className="max-w-xl py-16">
        <Suspense fallback={null}>
          <ResetPasswordPanel />
        </Suspense>
      </Container>
    </>
  );
}
