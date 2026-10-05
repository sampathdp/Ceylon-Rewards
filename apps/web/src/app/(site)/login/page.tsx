import type { Metadata } from "next";
import { Container } from "@/components/ui/Container";
import { Breadcrumb } from "@/components/ui/Breadcrumb";
import { Eyebrow, Serif } from "@/components/ui/SectionHeading";
import { LuxuryParticles } from "@/components/ui/LuxuryParticles";
import { AuthShowcaseCard } from "@/components/account/AuthShowcaseCard";
import { AuthPerksList } from "@/components/account/AuthPerksList";
import { LoginForm } from "@/components/account/LoginForm";
import { pageMetadata } from "@/lib/seo";

export const metadata: Metadata = {
  ...pageMetadata({
    title: "Member Sign In",
    description:
      "Sign in to your Ceylon Rewards account to access your digital card and private island privileges.",
    path: "/login",
  }),
  // Account pages are private: keep them out of search results.
  robots: { index: false, follow: false },
};

export default function LoginPage() {
  return (
    <section className="relative isolate min-h-[calc(100dvh-5rem)] overflow-hidden bg-black pb-20 pt-28 sm:pb-28 sm:pt-36 lg:pt-40">
      {/* Subtle background glow & particles */}
      <div
        aria-hidden="true"
        className="pointer-events-none absolute inset-x-0 top-0 -z-20 h-full bg-[radial-gradient(ellipse_at_top_left,rgba(223,183,74,0.05),transparent_60%)]"
      />
      <LuxuryParticles quantity={20} className="-z-10 opacity-35" />

      <Container className="relative">
        {/* Breadcrumb Navigation */}
        <div className="mb-8">
          <Breadcrumb items={[{ name: "Member Sign In", path: "/login" }]} />
        </div>

        {/* 2-Column Split Luxury Sanctum Grid */}
        <div className="grid items-start gap-12 lg:grid-cols-12 lg:gap-14 xl:gap-20">
          {/* Left Column: Prestige Editorial & 3D Card Showcase */}
          <div className="lg:col-span-5 xl:col-span-6 lg:sticky lg:top-28">
            <div className="max-w-xl">
              <Eyebrow>Member Sanctum</Eyebrow>
              <h1 className="mt-2 text-balance text-4xl font-semibold leading-[1.08] tracking-tight sm:text-5xl lg:text-6xl text-white">
                Welcome <Serif>back.</Serif>
              </h1>
              <p className="mt-4 text-base leading-relaxed text-neutral-300">
                Your key to Sri Lanka&apos;s most guarded sanctuaries. Access your digital card
                pass, unlock tier privileges across 500+ private villas and fine dining tables.
              </p>

              {/* 3D Interactive Signature Card */}
              <div className="mt-8 max-w-[460px]">
                <AuthShowcaseCard
                  holderName="PRESTIGE MEMBER"
                  tierLabel="ACTIVE MEMBER PASS"
                  membershipNo="CR · 2026 · VIP · 9210"
                />
              </div>

              {/* Quick Concierge Privileges & Guarantees */}
              <AuthPerksList mode="login" />
            </div>
          </div>

          {/* Right Column: The Authentication Suite */}
          <div className="lg:col-span-7 xl:col-span-6">
            <div className="mx-auto max-w-lg lg:max-w-none">
              <LoginForm />
            </div>
          </div>
        </div>
      </Container>
    </section>
  );
}
