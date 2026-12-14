"use client";

import { useState } from "react";
import { ArrowRight, Building2, Loader2 } from "lucide-react";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { Button } from "@/components/ui/Button";
import { FormMessage } from "@/components/ui/Field";
import { AccountNav } from "@/components/account/AccountNav";
import { StatusBadge } from "@/components/account/StatusBadge";
import { AccountLoading } from "./AccountLoading";
import { useApi } from "@/lib/api/use-api";
import { useRequireCustomer } from "@/lib/auth/use-account";
import { STATUS } from "@/lib/account/format";
import type { MembershipStatus } from "@/lib/account/types";
import {
  getMyOrganizations,
  organizationHref,
  rememberOrganization,
  type MyOrganizationEntry,
} from "@/lib/auth/org-routing";

const isStatus = (s: string | null): s is MembershipStatus => s !== null && s in STATUS;

/**
 * Organization selection after login, for a customer whose records link them to several
 * organizations with a website. The list is the API's answer for this session; choosing one
 * only opens that organization's public website and remembers it as a convenience.
 */
export function OrganizationChooser() {
  const { customer } = useRequireCustomer();
  const { data, loading, failed, reload } = useApi(getMyOrganizations, "/me/organizations");
  const [opening, setOpening] = useState<string | null>(null);

  if (!customer || loading) return <AccountLoading />;

  function open(organization: MyOrganizationEntry) {
    if (!organization.website_path) return;
    setOpening(organization.slug);
    rememberOrganization(organization.slug);
    window.location.assign(organizationHref(organization.website_path));
  }

  const organizations = data?.data ?? [];

  return (
    <>
      <PageHero
        eyebrow="Your organizations"
        title={
          <>
            Where would you like <Serif>to go?</Serif>
          </>
        }
        crumbs={[
          { name: "Account", path: "/account" },
          { name: "Organizations", path: "/account/organizations" },
        ]}
      />
      <Container className="max-w-4xl py-16">
        <AccountNav />

        {failed ? (
          <div className="space-y-4">
            <FormMessage tone="error">
              We could not load your organizations. Please try again in a moment.
            </FormMessage>
            <Button size="sm" variant="outline" onClick={reload}>
              Try again
            </Button>
          </div>
        ) : organizations.length === 0 ? (
          <div className="rounded-3xl border border-line bg-surface p-8">
            <p className="font-serif text-2xl">You are a Ceylon Rewards member.</p>
            <p className="mt-2 max-w-md text-sm text-muted">
              Your account is not linked to a partner organization.
            </p>
            <div className="mt-6">
              <Button href="/account" size="sm" arrow>
                Go to my account
              </Button>
            </div>
          </div>
        ) : (
          <>
            <ul className="grid gap-4 sm:grid-cols-2" aria-busy={opening !== null}>
              {organizations.map((o) => (
                <li key={o.slug}>
                  <button
                    type="button"
                    disabled={!o.website_path || opening !== null}
                    onClick={() => open(o)}
                    className="group flex h-full w-full items-center gap-5 rounded-3xl border border-line bg-surface p-6 text-left transition-colors duration-300 hover:border-gold/60 focus-visible:border-gold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold/40 disabled:cursor-not-allowed disabled:hover:border-line"
                  >
                    <span className="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-line bg-black">
                      {o.logo_url ? (
                        // eslint-disable-next-line @next/next/no-img-element -- remote media, static export
                        <img src={o.logo_url} alt="" className="size-full object-contain p-1.5" />
                      ) : (
                        <Building2 aria-hidden className="size-6 text-gold" />
                      )}
                    </span>
                    <span className="min-w-0 flex-1">
                      <span className="block truncate font-serif text-xl">{o.name}</span>
                      <span className="mt-2 flex flex-wrap items-center gap-2">
                        {isStatus(o.membership_status) && (
                          <StatusBadge status={o.membership_status} />
                        )}
                        {o.has_open_application && (
                          <span className="text-xs text-muted">Application in progress</span>
                        )}
                        {!o.website_path && (
                          <span className="text-xs text-muted">Website not available yet</span>
                        )}
                      </span>
                    </span>
                    {opening === o.slug ? (
                      <Loader2
                        aria-label="Opening"
                        className="size-5 shrink-0 animate-spin text-gold"
                      />
                    ) : (
                      o.website_path && (
                        <ArrowRight
                          aria-hidden
                          className="size-5 shrink-0 text-gold transition-transform duration-300 group-hover:translate-x-1"
                        />
                      )
                    )}
                  </button>
                </li>
              ))}
            </ul>
            <div className="mt-8">
              <Button href="/account" size="sm" variant="outline">
                Continue to my account
              </Button>
            </div>
          </>
        )}
      </Container>
    </>
  );
}
