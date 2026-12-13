"use client";

import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { Button } from "@/components/ui/Button";
import { FormMessage } from "@/components/ui/Field";
import { AccountNav } from "./AccountNav";
import { StatusBadge } from "./StatusBadge";
import { useMyMembership, useRequireCustomer } from "@/lib/auth/use-account";
import { AccountLoading } from "./AccountLoading";
import { STATUS, formatDate } from "@/lib/account/format";
import { ApplicationPanel } from "./ApplicationPanel";
import { OrganizationBenefits } from "./ProgrammeBenefits";

export function MembershipView() {
  const { customer } = useRequireCustomer();
  const { data: m, loading } = useMyMembership();

  if (!customer || loading) return <AccountLoading />;

  return (
    <>
      <PageHero
        eyebrow="Your account"
        title={
          <>
            Your <Serif>membership.</Serif>
          </>
        }
        crumbs={[
          { name: "Account", path: "/account" },
          { name: "Membership", path: "/account/membership" },
        ]}
      />
      <Container className="max-w-4xl py-16">
        <AccountNav />

        {m ? (
          <section
            aria-labelledby="details"
            className="rounded-3xl border border-line bg-surface p-8"
          >
            <div className="flex flex-wrap items-center justify-between gap-4">
              <h2 id="details" className="font-serif text-3xl">
                {(m.organization ?? m.programme)?.name ?? m.plan?.name ?? "Ceylon Rewards"}
              </h2>
              <StatusBadge status={m.status} />
            </div>
            {m.plan?.description && <p className="mt-3 text-sm text-muted">{m.plan.description}</p>}

            <dl className="mt-8 grid gap-6 sm:grid-cols-2">
              <div>
                <dt className="text-[11px] font-semibold uppercase tracking-[0.22em] text-muted">
                  Membership number
                </dt>
                <dd className="mt-2 font-mono tracking-widest text-gold-light">
                  {m.membership_number}
                </dd>
              </div>
              <div>
                <dt className="text-[11px] font-semibold uppercase tracking-[0.22em] text-muted">
                  Started
                </dt>
                <dd className="mt-2">{formatDate(m.starts_at)}</dd>
              </div>
              <div>
                <dt className="text-[11px] font-semibold uppercase tracking-[0.22em] text-muted">
                  {m.status === "expired" ? "Expired on" : "Valid until"}
                </dt>
                <dd className="mt-2">{formatDate(m.expires_at)}</dd>
              </div>
              {m.status === "active" && (
                <div>
                  <dt className="text-[11px] font-semibold uppercase tracking-[0.22em] text-muted">
                    Time remaining
                  </dt>
                  <dd className="mt-2">
                    {m.days_remaining} {m.days_remaining === 1 ? "day" : "days"}
                  </dd>
                </div>
              )}
            </dl>

            <div className="mt-8">
              <FormMessage tone={m.status === "active" ? "success" : "error"}>
                {STATUS[m.status].message}
              </FormMessage>
            </div>

            <div className="mt-8 flex flex-wrap gap-3">
              <Button href="/account/card" arrow>
                Open my card
              </Button>
              {m.status !== "active" && m.status !== "pending" && (
                <Button href="/contact?topic=membership" variant="outline">
                  Contact us
                </Button>
              )}
            </div>
          </section>
        ) : (
          <div className="rounded-3xl border border-dashed border-line-strong px-6 py-16 text-center">
            <h2 className="font-serif text-3xl">No membership yet.</h2>
            <p className="mx-auto mt-2 max-w-sm text-muted">
              When you become a member, the details and your digital card appear here.
            </p>
            <div className="mt-8">
              <Button href="/membership">See membership</Button>
            </div>
          </div>
        )}
        <ApplicationPanel />
        {m?.status === "active" && <OrganizationBenefits />}
      </Container>
    </>
  );
}
