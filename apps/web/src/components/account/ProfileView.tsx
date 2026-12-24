"use client";

import Link from "next/link";
import { useSearchParams } from "next/navigation";
import type { ReactNode } from "react";
import {
  ArrowUpRight,
  BadgeCheck,
  Building2,
  CalendarDays,
  CreditCard,
  Mail,
  MailWarning,
  MapPin,
  Phone,
} from "lucide-react";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { Button } from "@/components/ui/Button";
import { FormMessage } from "@/components/ui/Field";
import { AccountNav } from "./AccountNav";
import { ProfileForm } from "./ProfileForm";
import { PhotoManager } from "./PhotoManager";
import { EmailChangeForm } from "./EmailChangeForm";
import { PasswordChangeForm } from "./PasswordChangeForm";
import { ResendVerification } from "./ResendVerification";
import { StatusBadge } from "./StatusBadge";
import { SignOutButton } from "./SignOutButton";
import { Avatar, displayName } from "./UserMenu";
import { AccountLoading } from "./AccountLoading";
import { useApi } from "@/lib/api/use-api";
import { getAllDistricts, type ApiDistrict } from "@/lib/api/public";
import { useMyMembership, useRequireCustomer } from "@/lib/auth/use-account";
import { getMyOrganizations, organizationHref } from "@/lib/auth/org-routing";
import { STATUS, formatDate } from "@/lib/account/format";
import type { MembershipStatus, MyProfile } from "@/lib/account/types";

const card = "rounded-3xl border border-line bg-surface p-6 sm:p-8";
const heading = "text-[11px] font-semibold uppercase tracking-[0.28em] text-gold";

const isStatus = (s: string | null): s is MembershipStatus => s !== null && s in STATUS;

/** Fields that make a profile complete, with the label shown when one is missing. */
const COMPLETION: [keyof MyProfile, string][] = [
  ["has_photo", "photo"],
  ["phone", "mobile number"],
  ["date_of_birth", "date of birth"],
  ["address_line", "address"],
  ["district", "district"],
];

function Section({
  id,
  title,
  note,
  children,
}: {
  id: string;
  title: string;
  note?: string;
  children: ReactNode;
}) {
  return (
    <section aria-labelledby={id} className={`${card} scroll-mt-28`}>
      <h2 id={id} className={heading}>
        {title}
      </h2>
      {note && <p className="mt-2 text-sm text-muted">{note}</p>}
      <div className="mt-6">{children}</div>
    </section>
  );
}

function Detail({ label, children }: { label: string; children: ReactNode }) {
  return (
    <div className="border-b border-line/60 py-3 last:border-0 sm:grid sm:grid-cols-[11rem_1fr] sm:gap-4">
      <dt className="text-xs uppercase tracking-[0.18em] text-muted">{label}</dt>
      <dd className="mt-1 text-sm text-foreground/90 sm:mt-0">{children}</dd>
    </div>
  );
}

const missing = <span className="text-muted">Not added</span>;

/**
 * Everything the member's account holds, with the parts they can change. `home` embeds it in an
 * organization website (its own header and footer around it): no Ceylon Rewards hero or account
 * tabs, and signing out returns to that website.
 */
export function ProfileView({ home }: { home?: string } = {}) {
  const { customer: profile } = useRequireCustomer();
  const { data: membership, loading: membershipLoading } = useMyMembership();
  const organizations = useApi(getMyOrganizations, "/me/organizations");
  const districts = useApi<ApiDistrict[]>(getAllDistricts, "/public/districts?all=1");
  const change = useSearchParams().get("email_change");

  if (!profile) return <AccountLoading />;

  const district = districts.data?.find((d) => d.slug === profile.district)?.name;
  const done = COMPLETION.filter(([key]) => Boolean(profile[key]));
  const percent = Math.round((done.length / COMPLETION.length) * 100);
  const todo = COMPLETION.filter(([key]) => !profile[key]).map(([, label]) => label);
  const orgs = organizations.data?.data ?? [];

  const embedded = home !== undefined;

  return (
    <div className={embedded ? "bg-background text-foreground" : undefined}>
      {embedded ? (
        <Container className="max-w-6xl pt-14">
          <p className={heading}>Your account</p>
          <h1 className="mt-3 font-serif text-4xl sm:text-5xl">
            Your <Serif>profile.</Serif>
          </h1>
        </Container>
      ) : (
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
      )}
      <Container className={embedded ? "max-w-6xl py-10" : "max-w-6xl py-16"}>
        {!embedded && <AccountNav />}

        {change === "done" && (
          <div className="mb-6">
            <FormMessage tone="success">Your email address was changed.</FormMessage>
          </div>
        )}
        {change === "failed" && (
          <div className="mb-6">
            <FormMessage tone="error">
              That confirmation link could not be used. It may have expired, or the address is no
              longer available. You can request a new one below.
            </FormMessage>
          </div>
        )}

        <div className="grid items-start gap-6 lg:grid-cols-[340px_1fr]">
          {/* Summary */}
          <aside className="space-y-6 lg:sticky lg:top-28">
            <div className={`${card} relative overflow-hidden`}>
              <div
                aria-hidden
                className="pointer-events-none absolute -top-24 left-1/2 h-48 w-[140%] -translate-x-1/2 rounded-full bg-[radial-gradient(ellipse_at_center,rgba(212,175,55,0.16),transparent_65%)]"
              />
              <div className="relative flex flex-col items-center text-center">
                <Avatar profile={profile} className="size-24 text-2xl" />
                <p className="mt-4 font-serif text-2xl">{displayName(profile)}</p>
                {membership && (
                  <p className="mt-1 text-xs uppercase tracking-[0.2em] text-gold">
                    {membership.plan?.name ?? "Member"}
                  </p>
                )}
                <div className="mt-3">
                  {membership ? (
                    <StatusBadge status={membership.status} />
                  ) : (
                    !membershipLoading && (
                      <span className="text-xs text-muted">No membership yet</span>
                    )
                  )}
                </div>
              </div>

              <ul className="relative mt-6 space-y-3 border-t border-line/60 pt-6 text-sm">
                <li className="flex items-start gap-3">
                  <Mail aria-hidden className="mt-0.5 size-4 shrink-0 text-gold" />
                  <span className="min-w-0 break-words">
                    {profile.email}
                    <span
                      className={`mt-1 flex items-center gap-1 text-xs ${profile.email_verified ? "text-emerald-300" : "text-gold-light"}`}
                    >
                      {profile.email_verified ? (
                        <>
                          <BadgeCheck aria-hidden className="size-3.5" /> Verified
                        </>
                      ) : (
                        <>
                          <MailWarning aria-hidden className="size-3.5" /> Not confirmed yet
                        </>
                      )}
                    </span>
                  </span>
                </li>
                <li className="flex items-center gap-3">
                  <Phone aria-hidden className="size-4 shrink-0 text-gold" />
                  {profile.phone ?? <span className="text-muted">No mobile number</span>}
                </li>
                <li className="flex items-center gap-3">
                  <MapPin aria-hidden className="size-4 shrink-0 text-gold" />
                  {district ?? <span className="text-muted">No district</span>}
                </li>
                {profile.created_at && (
                  <li className="flex items-center gap-3">
                    <CalendarDays aria-hidden className="size-4 shrink-0 text-gold" />
                    Member since {formatDate(profile.created_at)}
                  </li>
                )}
              </ul>

              <div className="relative mt-6 border-t border-line/60 pt-6">
                <div className="flex items-center justify-between text-xs">
                  <span className="uppercase tracking-[0.18em] text-muted">Profile complete</span>
                  <span className="font-semibold text-gold-light">{percent}%</span>
                </div>
                <div
                  role="progressbar"
                  aria-label="Profile completeness"
                  aria-valuenow={percent}
                  aria-valuemin={0}
                  aria-valuemax={100}
                  className="mt-2 h-1.5 overflow-hidden rounded-full bg-white/5"
                >
                  <div
                    className="h-full rounded-full bg-gold-gradient transition-[width] duration-700"
                    style={{ width: `${percent}%` }}
                  />
                </div>
                {todo.length > 0 && (
                  <p className="mt-3 text-xs text-muted">Still to add: {todo.join(", ")}.</p>
                )}
              </div>

              {membership && (
                <div className="relative mt-6">
                  <Button href="/account/card" size="sm" arrow className="w-full">
                    Open my card
                  </Button>
                </div>
              )}
            </div>

            <nav aria-label="On this page" className={`${card} hidden lg:block`}>
              <ul className="space-y-1 text-sm">
                {[
                  ["#details", "Personal details"],
                  ["#photo", "Photo"],
                  ["#membership", "Membership"],
                  ["#organizations", "Organizations"],
                  ["#account", "Account"],
                  ["#security", "Email & password"],
                ].map(([href, label]) => (
                  <li key={href}>
                    <a
                      href={href}
                      className="block rounded-xl px-3 py-2 text-foreground/75 transition-colors hover:bg-gold/5 hover:text-gold-light"
                    >
                      {label}
                    </a>
                  </li>
                ))}
              </ul>
            </nav>
          </aside>

          {/* Details */}
          <div className="min-w-0 space-y-6">
            {!profile.email_verified && (
              <div className="flex flex-col gap-4 rounded-3xl border border-gold/30 bg-gold/5 p-6 sm:flex-row sm:items-center sm:justify-between">
                <p className="flex items-start gap-3 text-sm text-foreground/85">
                  <MailWarning aria-hidden className="mt-0.5 size-5 shrink-0 text-gold" />
                  Please confirm {profile.email}. We sent you a link when you signed up.
                </p>
                <ResendVerification />
              </div>
            )}

            <Section
              id="details"
              title="Personal details"
              note="Used on your membership card and to contact you about your privileges."
            >
              <ProfileForm profile={profile} />
            </Section>

            <Section
              id="photo"
              title="Photo"
              note="Your profile picture, shown in your account. Optional."
            >
              <PhotoManager hasPhoto={profile.has_photo} />
            </Section>

            <Section id="membership" title="Membership">
              {membershipLoading ? (
                <p className="text-sm text-muted">Loading…</p>
              ) : membership ? (
                <>
                  <dl>
                    <Detail label="Plan">{membership.plan?.name ?? "Ceylon Rewards"}</Detail>
                    <Detail label="Membership no.">
                      <span className="font-mono tracking-wider">
                        {membership.membership_number}
                      </span>
                    </Detail>
                    <Detail label="Status">
                      <StatusBadge status={membership.status} />
                    </Detail>
                    <Detail label="Started">{formatDate(membership.starts_at)}</Detail>
                    <Detail label={membership.status === "expired" ? "Expired" : "Valid until"}>
                      {formatDate(membership.expires_at)}
                      {membership.status === "active" && (
                        <span className="ml-2 text-xs text-muted">
                          ({membership.days_remaining} days left)
                        </span>
                      )}
                    </Detail>
                    {membership.organization && (
                      <Detail label="Organization">{membership.organization.name}</Detail>
                    )}
                  </dl>
                  <p className="mt-4 text-sm text-foreground/70">
                    {STATUS[membership.status].message}
                  </p>
                  <div className="mt-6 flex flex-wrap gap-3">
                    <Button href="/account/card" size="sm" arrow>
                      <CreditCard aria-hidden className="size-4" />
                      My card
                    </Button>
                    <Button href="/account/membership" size="sm" variant="outline">
                      Membership details
                    </Button>
                  </div>
                </>
              ) : (
                <div>
                  <p className="text-sm text-muted">
                    You do not have a membership yet. Start one to unlock your digital card.
                  </p>
                  <div className="mt-5">
                    <Button href="/membership" size="sm" arrow>
                      See membership
                    </Button>
                  </div>
                </div>
              )}
            </Section>

            <Section
              id="organizations"
              title="Organizations"
              note="Partner organizations your account belongs to."
            >
              {organizations.loading ? (
                <p className="text-sm text-muted">Loading…</p>
              ) : organizations.failed ? (
                <p className="text-sm text-muted">
                  Your organizations could not be loaded right now.
                </p>
              ) : orgs.length === 0 ? (
                <p className="text-sm text-muted">
                  You are a Ceylon Rewards member, not linked to a partner organization.
                </p>
              ) : (
                <ul className="grid gap-3 sm:grid-cols-2">
                  {orgs.map((o) => (
                    <li
                      key={o.slug}
                      className="flex items-center gap-4 rounded-2xl border border-line bg-black/30 p-4"
                    >
                      <span className="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-line bg-black">
                        {o.logo_url ? (
                          // eslint-disable-next-line @next/next/no-img-element -- remote media
                          <img src={o.logo_url} alt="" className="size-full object-contain p-1" />
                        ) : (
                          <Building2 aria-hidden className="size-5 text-gold" />
                        )}
                      </span>
                      <span className="min-w-0 flex-1">
                        <span className="block truncate font-medium">{o.name}</span>
                        <span className="mt-1 flex flex-wrap items-center gap-2 text-xs text-muted">
                          {o.is_account_organization && <span>Your organization</span>}
                          {isStatus(o.membership_status) && (
                            <StatusBadge status={o.membership_status} />
                          )}
                          {o.has_open_application && <span>Application in progress</span>}
                        </span>
                      </span>
                      {o.website_path && (
                        <a
                          href={organizationHref(o.website_path)}
                          aria-label={`Open the ${o.name} website`}
                          className="flex size-10 shrink-0 items-center justify-center rounded-full border border-line text-gold transition-colors hover:border-gold"
                        >
                          <ArrowUpRight aria-hidden className="size-4" />
                        </a>
                      )}
                    </li>
                  ))}
                </ul>
              )}
            </Section>

            <Section id="account" title="Account">
              <dl>
                <Detail label="Account ID">
                  <span className="break-all font-mono text-xs tracking-wider">{profile.id}</span>
                </Detail>
                <Detail label="Account type">Member</Detail>
                <Detail label="Created">
                  {profile.created_at ? formatDate(profile.created_at) : missing}
                </Detail>
                <Detail label="Email">
                  {profile.email}{" "}
                  <span className="text-xs text-muted">
                    ({profile.email_verified ? "verified" : "not confirmed"})
                  </span>
                </Detail>
                <Detail label="Mobile">{profile.phone ?? missing}</Detail>
                <Detail label="Nationality">
                  {profile.nationality === "foreign"
                    ? "Foreign national"
                    : profile.nationality === "sri_lankan"
                      ? "Sri Lankan"
                      : missing}
                </Detail>
                <Detail
                  label={profile.nationality === "foreign" ? "Passport number" : "NIC number"}
                >
                  {(profile.nationality === "foreign"
                    ? profile.passport_number
                    : profile.national_id) ?? missing}
                </Detail>
                <Detail label="Date of birth">
                  {profile.date_of_birth ? formatDate(profile.date_of_birth) : missing}
                </Detail>
                <Detail label="Address">{profile.address_line ?? missing}</Detail>
                <Detail label="District">
                  {district ?? (profile.district ? profile.district : missing)}
                </Detail>
                <Detail label="Marketing emails">
                  {profile.marketing_opt_in ? "Subscribed" : "Not subscribed"}
                </Detail>
              </dl>
            </Section>

            <section aria-labelledby="security" className={`${card} scroll-mt-28`}>
              <h2 id="security" className={heading}>
                Email &amp; password
              </h2>
              <div className="mt-6 grid gap-10">
                <div>
                  <h3 className="mb-4 font-serif text-xl">Email address</h3>
                  <EmailChangeForm currentEmail={profile.email} />
                </div>
                <div className="border-t border-line/60 pt-10">
                  <h3 className="mb-4 font-serif text-xl">Password</h3>
                  <PasswordChangeForm />
                </div>
              </div>
            </section>

            <div className="flex flex-wrap items-center justify-between gap-4 pt-2">
              <Link
                href="/privacy"
                className="text-sm text-muted underline-offset-4 hover:text-gold-light hover:underline"
              >
                How we use your data
              </Link>
              <SignOutButton destination={home} />
            </div>
          </div>
        </div>
      </Container>
    </div>
  );
}
