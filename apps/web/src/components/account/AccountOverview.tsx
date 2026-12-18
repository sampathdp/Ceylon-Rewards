"use client";

import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { ArrowRight, Camera, MailWarning } from "lucide-react";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { Button } from "@/components/ui/Button";
import { FormMessage } from "@/components/ui/Field";
import { AccountNav } from "@/components/account/AccountNav";
import { StatusBadge } from "@/components/account/StatusBadge";
import { ResendVerification } from "@/components/account/ResendVerification";
import { SignOutButton } from "@/components/account/SignOutButton";
import { useMyMembership, useRequireCustomer } from "@/lib/auth/use-account";
import { AccountLoading } from "./AccountLoading";
import { STATUS, formatDate } from "@/lib/account/format";

/**
 * The signed-in area. The session is checked with the API before anything shows;
 * the API stays the authority (every account endpoint re-checks it).
 */
export function AccountOverview() {
  const { customer } = useRequireCustomer();
  const { data: membership, loading } = useMyMembership();
  const justVerified = useSearchParams().get("email_verified") === "1";

  if (!customer || loading) return <AccountLoading />;

  return (
    <>
      <PageHero
        eyebrow="Your account"
        title={
          <>
            Hello, <Serif>{customer.first_name ?? "member"}.</Serif>
          </>
        }
        crumbs={[{ name: "Account", path: "/account" }]}
      />
      <Container className="max-w-4xl py-16">
        <AccountNav />

        <div className="space-y-6">
          {justVerified && (
            <FormMessage tone="success">Your email address is confirmed. Thank you.</FormMessage>
          )}
          {!customer.email_verified && (
            <div className="flex flex-col gap-4 rounded-3xl border border-gold/30 bg-gold/5 p-6 sm:flex-row sm:items-center sm:justify-between">
              <p className="flex items-start gap-3 text-sm text-foreground/85">
                <MailWarning aria-hidden className="mt-0.5 size-5 shrink-0 text-gold" />
                Please confirm {customer.email}. We sent you a link when you signed up.
              </p>
              <ResendVerification />
            </div>
          )}

          {!customer.has_photo && (
            <div className="flex flex-col gap-4 rounded-3xl border border-line bg-surface p-6 sm:flex-row sm:items-center sm:justify-between">
              <p className="flex items-start gap-3 text-sm text-foreground/85">
                <Camera aria-hidden className="mt-0.5 size-5 shrink-0 text-gold" />
                Add a profile photo so your account feels like yours. Optional, and only you can see
                it.
              </p>
              <Button href="/account/profile#photo" size="sm" variant="outline">
                Add a photo
              </Button>
            </div>
          )}

          <section
            aria-labelledby="membership"
            className="rounded-3xl border border-line bg-surface p-8"
          >
            <div className="flex flex-wrap items-center justify-between gap-4">
              <h2
                id="membership"
                className="text-[11px] font-semibold uppercase tracking-[0.28em] text-gold"
              >
                Membership
              </h2>
              {membership && <StatusBadge status={membership.status} />}
            </div>

            {membership ? (
              <>
                <p className="mt-5 font-serif text-3xl">
                  {membership.plan?.name ?? "Ceylon Rewards"}
                </p>
                <p className="mt-2 text-sm text-muted">
                  {membership.status === "expired" ? "Expired on" : "Valid until"}{" "}
                  {formatDate(membership.expires_at)}
                </p>
                <p className="mt-4 text-sm text-foreground/75">
                  {STATUS[membership.status].message}
                </p>
                <div className="mt-6 flex flex-wrap gap-3">
                  <Button href="/account/card" size="sm" arrow>
                    Open my card
                  </Button>
                  <Button href="/account/membership" size="sm" variant="outline">
                    Membership details
                  </Button>
                </div>
              </>
            ) : (
              <>
                <p className="mt-5 font-serif text-3xl">No membership yet.</p>
                <p className="mt-2 max-w-md text-sm text-muted">
                  Your account is ready. Get in touch to start your membership and unlock your
                  digital card.
                </p>
                <div className="mt-6">
                  <Button href="/membership" size="sm" arrow>
                    See membership
                  </Button>
                </div>
              </>
            )}
          </section>

          <section aria-labelledby="you" className="rounded-3xl border border-line bg-surface p-8">
            <h2
              id="you"
              className="text-[11px] font-semibold uppercase tracking-[0.28em] text-gold"
            >
              Your details
            </h2>
            <p className="mt-5 text-sm text-foreground/85">{customer.email}</p>
            <Link
              href="/account/profile"
              className="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-gold-light hover:text-white"
            >
              Edit profile <ArrowRight aria-hidden className="size-4" />
            </Link>
          </section>

          <SignOutButton />
        </div>
      </Container>
    </>
  );
}
