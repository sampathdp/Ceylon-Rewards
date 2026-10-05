"use client";

import { useState } from "react";
import { Container } from "@/components/ui/Container";
import { Breadcrumb } from "@/components/ui/Breadcrumb";
import { Eyebrow, Serif } from "@/components/ui/SectionHeading";
import { LuxuryParticles } from "@/components/ui/LuxuryParticles";
import { AuthShowcaseCard } from "@/components/account/AuthShowcaseCard";
import { AuthPerksList } from "@/components/account/AuthPerksList";
import { SignUpForm } from "@/components/account/SignUpForm";

export function RegisterClientView() {
  const [candidateName, setCandidateName] = useState("");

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
          <Breadcrumb items={[{ name: "Membership Application", path: "/register" }]} />
        </div>

        {/* 2-Column Split Luxury Sanctum Grid */}
        <div className="grid items-start gap-12 lg:grid-cols-12 lg:gap-14 xl:gap-20">
          {/* Left Column: Live Card Forge & Privileges */}
          <div className="lg:col-span-5 xl:col-span-6 lg:sticky lg:top-28">
            <div className="max-w-xl">
              <Eyebrow>Private Circle Invitation</Eyebrow>
              <h1 className="mt-2 text-balance text-4xl font-semibold leading-[1.08] tracking-tight sm:text-5xl lg:text-6xl text-white">
                Craft your <Serif>private pass.</Serif>
              </h1>
              <p className="mt-4 text-base leading-relaxed text-neutral-300">
                Join an exclusive circle of island travelers and connoisseurs. Experience
                preferential rates, private table holds, and bespoke perks at 500+ handpicked
                sanctuaries.
              </p>

              {/* Dynamic Live-Embossed Card Showcase */}
              <div className="mt-8 max-w-[460px]">
                <AuthShowcaseCard
                  holderName={candidateName}
                  candidateMode
                  tierLabel="SIGNATURE PASS"
                  membershipNo="CR · 2026 · VIP · 8842"
                />
              </div>

              {/* Curated Privileges Highlights */}
              <AuthPerksList mode="register" />
            </div>
          </div>

          {/* Right Column: The Application Form */}
          <div className="lg:col-span-7 xl:col-span-6">
            <div className="mx-auto max-w-xl lg:max-w-none">
              <SignUpForm onNameChange={setCandidateName} />
            </div>
          </div>
        </div>
      </Container>
    </section>
  );
}
