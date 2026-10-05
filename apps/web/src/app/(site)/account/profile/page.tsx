import type { Metadata } from "next";
import { connection } from "next/server";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { FormMessage } from "@/components/ui/Field";
import { AccountNav } from "@/components/account/AccountNav";
import { ProfileForm } from "@/components/account/ProfileForm";
import { PhotoManager } from "@/components/account/PhotoManager";
import { EmailChangeForm } from "@/components/account/EmailChangeForm";
import { requireCustomer } from "@/lib/auth/customer-server";

export const metadata: Metadata = {
  title: "Your profile",
  robots: { index: false, follow: false },
};

const card = "rounded-3xl border border-line bg-surface p-8";
const heading = "text-[11px] font-semibold uppercase tracking-[0.28em] text-gold";

export default async function ProfilePage({ searchParams }: PageProps<"/account/profile">) {
  await connection();
  const profile = await requireCustomer();
  const change = (await searchParams).email_change;

  return (
    <>
      <PageHero
        eyebrow="Your account"
        title={
          <>
            Your <Serif>profile.</Serif>
          </>
        }
        crumbs={[
          { name: "Account", path: "/account" },
          { name: "Profile", path: "/account/profile" },
        ]}
      />
      <Container className="max-w-4xl py-16">
        <AccountNav />

        <div className="space-y-6">
          {change === "done" && (
            <FormMessage tone="success">Your email address was changed.</FormMessage>
          )}
          {change === "failed" && (
            <FormMessage tone="error">
              That confirmation link could not be used. It may have expired, or the address is no
              longer available. You can request a new one below.
            </FormMessage>
          )}

          <section aria-labelledby="photo" className={card}>
            <h2 id="photo" className={`${heading} mb-6`}>
              Photo
            </h2>
            <PhotoManager hasPhoto={profile.has_photo} />
          </section>

          <section aria-labelledby="details" className={card}>
            <h2 id="details" className={`${heading} mb-6`}>
              Details
            </h2>
            <ProfileForm profile={profile} />
          </section>

          <section aria-labelledby="email" className={card}>
            <h2 id="email" className={`${heading} mb-6`}>
              Email address
            </h2>
            <EmailChangeForm currentEmail={profile.email} />
          </section>
        </div>
      </Container>
    </>
  );
}
