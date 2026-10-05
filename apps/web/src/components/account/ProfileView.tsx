"use client";

import { useSearchParams } from "next/navigation";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { FormMessage } from "@/components/ui/Field";
import { AccountNav } from "./AccountNav";
import { ProfileForm } from "./ProfileForm";
import { PhotoManager } from "./PhotoManager";
import { EmailChangeForm } from "./EmailChangeForm";
import { useRequireCustomer } from "@/lib/auth/use-account";
import { AccountLoading } from "./AccountLoading";

const card = "rounded-3xl border border-line bg-surface p-8";
const heading = "text-[11px] font-semibold uppercase tracking-[0.28em] text-gold";

export function ProfileView() {
  const { customer: profile } = useRequireCustomer();
  const change = useSearchParams().get("email_change");

  if (!profile) return <AccountLoading />;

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
