import type { Metadata } from "next";
import Link from "next/link";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { ForgotPasswordForm } from "@/components/account/ForgotPasswordForm";

export const metadata: Metadata = {
  title: "Forgot password",
  robots: { index: false, follow: false },
};

export default function ForgotPasswordPage() {
  return (
    <>
      <PageHero
        eyebrow="Members"
        title={
          <>
            Reset your <Serif>password.</Serif>
          </>
        }
        description="Enter your email and we will send you a link to choose a new one."
        crumbs={[{ name: "Forgot password", path: "/forgot-password" }]}
      />
      <Container className="max-w-xl py-16">
        <ForgotPasswordForm />
        <p className="mt-8 text-center text-sm text-muted">
          <Link
            href="/login"
            className="text-gold-light underline underline-offset-4 hover:text-white"
          >
            Back to sign in
          </Link>
        </p>
      </Container>
    </>
  );
}
