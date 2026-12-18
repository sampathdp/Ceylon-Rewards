"use client";

import { useState } from "react";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { FormMessage } from "@/components/ui/Field";
import { AccountNav } from "./AccountNav";
import { AccountLoading } from "./AccountLoading";
import { BusinessForm } from "./BusinessForm";
import { useApi } from "@/lib/api/use-api";
import { useRequireCustomer } from "@/lib/auth/use-account";
import { getMyBusiness, type MyBusiness } from "@/lib/account/business";
import { formatDate } from "@/lib/account/format";

const card = "rounded-3xl border border-line bg-surface p-6 sm:p-8";

/** What the owner is told about where their business is in review. */
function StatusNote({ business }: { business: MyBusiness }) {
  if (business.status === "active") {
    return (
      <FormMessage tone="success">
        Approved and live
        {business.published_at ? ` since ${formatDate(business.published_at)}` : ""}.
      </FormMessage>
    );
  }
  if (business.status === "draft") {
    return (
      <FormMessage tone="success">
        Waiting for approval
        {business.submitted_at ? ` (submitted ${formatDate(business.submitted_at)})` : ""}. Your
        business is not public until Ceylon Rewards approves it. You can still edit it.
      </FormMessage>
    );
  }
  return (
    <FormMessage tone="error">
      This business is currently hidden from the website. Please contact Ceylon Rewards.
    </FormMessage>
  );
}

/** `/account/business`: create the member's business profile, then keep it up to date. */
export function BusinessView() {
  const { customer } = useRequireCustomer();
  const loaded = useApi<MyBusiness | null>(getMyBusiness, "/me/business");
  const [saved, setSaved] = useState<MyBusiness | null>(null);

  if (!customer || loaded.loading) return <AccountLoading />;

  const business = saved ?? loaded.data ?? null;

  return (
    <div>
      <PageHero
        eyebrow="Your account"
        title={
          <>
            Your <Serif>business.</Serif>
          </>
        }
        crumbs={[
          { name: "Account", path: "/account" },
          { name: "Business", path: "/account/business" },
        ]}
      />
      <Container className="max-w-4xl py-16">
        <AccountNav />
        {loaded.failed && (
          <div className="mb-6">
            <FormMessage tone="error">
              We could not load your business. Please refresh and try again.
            </FormMessage>
          </div>
        )}
        {business && (
          <div className="mb-6">
            <StatusNote business={business} />
          </div>
        )}
        <section aria-labelledby="business-heading" className={card}>
          <h2
            id="business-heading"
            className="text-[11px] font-semibold uppercase tracking-[0.28em] text-gold"
          >
            {business ? "Business details" : "Create your business profile"}
          </h2>
          {!business && (
            <p className="mt-2 text-sm text-muted">
              Tell us about your business. After you submit, Ceylon Rewards reviews it before it
              appears on the website.
            </p>
          )}
          <div className="mt-6">
            <BusinessForm business={business} onSaved={setSaved} />
          </div>
        </section>
      </Container>
    </div>
  );
}
