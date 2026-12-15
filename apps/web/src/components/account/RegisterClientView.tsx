"use client";

import { useEffect, useState } from "react";
import Image from "next/image";
import { apiFetch } from "@/lib/api/client";
import { ApiError } from "@/lib/api/errors";
import { Container } from "@/components/ui/Container";
import { Breadcrumb } from "@/components/ui/Breadcrumb";
import { Eyebrow, Serif } from "@/components/ui/SectionHeading";
import { LuxuryParticles } from "@/components/ui/LuxuryParticles";
import { AuthShowcaseCard } from "@/components/account/AuthShowcaseCard";
import { AuthPerksList } from "@/components/account/AuthPerksList";
import { SignUpForm } from "@/components/account/SignUpForm";

export function RegisterClientView() {
  const [candidateName, setCandidateName] = useState("");
  const [selected, setSelected] = useState<{
    slug: string;
    name: string;
    primary_color: string;
    description: string | null;
    logo_url: string | null;
    landing_content: { heading?: string; body?: string } | null;
  } | null>(null);
  const [checkingProgramme, setCheckingProgramme] = useState(true);
  const [programmeError, setProgrammeError] = useState<string | null>(null);
  // A single-use invite link: its secret, and the email it was made for (if any).
  const [invite, setInvite] = useState<{
    secret: string;
    email: string | null;
    card: string | null;
  } | null>(null);

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const secret = params.get("invite");
    if (secret) {
      apiFetch<{
        data: {
          organization: NonNullable<typeof selected>;
          email: string | null;
          card_number: string | null;
        };
      }>("/public/invites/lookup", { method: "POST", body: { invite: secret } })
        .then(({ data }) => {
          setSelected(data.organization);
          setInvite({ secret, email: data.email, card: data.card_number });
        })
        .catch((error: unknown) =>
          setProgrammeError(
            error instanceof ApiError && error.code === "invite_invalid"
              ? "This invite link has expired or has already been used. Please ask for a new one."
              : "We could not check this invite link. Please try again later.",
          ),
        )
        .finally(() => setCheckingProgramme(false));
      return;
    }
    // `programme` is the address older links and QR codes still use.
    const slug = params.get("organization") ?? params.get("programme");
    if (!slug) {
      queueMicrotask(() => setCheckingProgramme(false));
      return;
    }
    apiFetch<{
      data: {
        slug: string;
        name: string;
        primary_color: string;
        description: string | null;
        logo_url: string | null;
        landing_content: { heading?: string; body?: string } | null;
      }[];
    }>("/public/organizations")
      .then(({ data }) => {
        const programme = data.find((item) => item.slug === slug);
        if (programme) setSelected(programme);
        else setProgrammeError("This organization is not currently accepting registration.");
      })
      .catch(() =>
        setProgrammeError("We could not check this organization. Please try again later."),
      )
      .finally(() => setCheckingProgramme(false));
  }, []);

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
              {selected?.logo_url && (
                <Image
                  src={selected.logo_url}
                  alt=""
                  width={72}
                  height={72}
                  className="mb-5 size-18 object-contain"
                  unoptimized
                />
              )}
              <Eyebrow>{selected?.name ?? "Private Circle Invitation"}</Eyebrow>
              <h1 className="mt-2 text-balance text-4xl font-semibold leading-[1.08] tracking-tight sm:text-5xl lg:text-6xl text-white">
                {selected?.landing_content?.heading ?? (
                  <>
                    Craft your <Serif>private pass.</Serif>
                  </>
                )}
              </h1>
              <p className="mt-4 text-base leading-relaxed text-neutral-300">
                {selected
                  ? (selected.landing_content?.body ??
                    selected.description ??
                    `Apply for ${selected.name} membership.`)
                  : "Join Ceylon Rewards and discover membership benefits with participating partners."}
              </p>
              {invite?.card && (
                <p className="mt-3 text-sm text-gold">
                  Card {invite.card} is reserved for you and is activated once your membership
                  starts.
                </p>
              )}

              {/* Dynamic Live-Embossed Card Showcase */}
              <div className="mt-8 max-w-[460px]">
                <AuthShowcaseCard
                  holderName={candidateName}
                  candidateMode
                  tierLabel={selected ? "MEMBERSHIP APPLICATION" : "SIGNATURE PASS"}
                  membershipNo={
                    invite?.card
                      ? `CARD ${invite.card}`
                      : selected
                        ? "ISSUED AFTER APPROVAL"
                        : "CR · 2026 · VIP · 8842"
                  }
                />
              </div>

              {/* Curated Privileges Highlights */}
              {(!selected || selected.slug === "ceylon-rewards") && (
                <AuthPerksList mode="register" />
              )}
            </div>
          </div>

          {/* Right Column: The Application Form */}
          <div className="lg:col-span-7 xl:col-span-6">
            <div className="mx-auto max-w-xl lg:max-w-none">
              {checkingProgramme ? (
                <p className="rounded-2xl border border-line p-6 text-muted">
                  Checking registration…
                </p>
              ) : programmeError ? (
                <p role="alert" className="rounded-2xl border border-red-500/30 p-6 text-red-200">
                  {programmeError}
                </p>
              ) : (
                <SignUpForm
                  onNameChange={setCandidateName}
                  organization={invite ? undefined : selected?.slug}
                  invite={invite?.secret}
                  invitedEmail={invite?.email ?? undefined}
                />
              )}
            </div>
          </div>
        </div>
      </Container>
    </section>
  );
}
