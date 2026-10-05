import type { Metadata } from "next";
import { Container } from "@/components/ui/Container";
import { Button } from "@/components/ui/Button";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { ResetPasswordForm } from "@/components/account/ResetPasswordForm";

export const metadata: Metadata = {
  title: "Choose a new password",
  // The link carries a secret token: never index it, never send it onward in a Referer header.
  robots: { index: false, follow: false },
  referrer: "no-referrer",
};

export default async function ResetPasswordPage({ searchParams }: PageProps<"/reset-password">) {
  const params = await searchParams;
  const token = typeof params.token === "string" ? params.token : "";
  const email = typeof params.email === "string" ? params.email : "";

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
        {token && email ? (
          <ResetPasswordForm token={token} email={email} />
        ) : (
          <div className="rounded-3xl border border-dashed border-line-strong p-10 text-center">
            <h2 className="font-serif text-3xl">This link is not valid.</h2>
            <p className="mt-2 text-muted">Reset links work once and expire after an hour.</p>
            <div className="mt-6">
              <Button href="/forgot-password">Request a new link</Button>
            </div>
          </div>
        )}
      </Container>
    </>
  );
}
