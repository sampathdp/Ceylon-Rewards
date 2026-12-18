"use client";

import { BadgeCheck, Plus, UserRound } from "lucide-react";
import { ActionPanel, type PanelAction } from "@/admin/components/ui/ActionPanel";
import { LinkButton } from "@/admin/components/ui/Button";
import { Card, Panel } from "@/admin/components/ui/Card";
import { BackLink, DetailGroups, StatStrip } from "@/admin/components/ui/Detail";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { customerSuspensionAction } from "@/admin/features/customers/actions";
import type { CustomerDetail as Customer } from "@/admin/features/memberships/types";
import type { Item } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import Link from "@/admin/components/ui/Link";
import { formatDateTime } from "@/admin/lib/format";
import { useSlug } from "@/lib/use-slug";

const reasonField = [{ name: "reason", label: "Reason (optional)" }];

export function CustomerView() {
  const id = useSlug();
  const result = useAdminQuery<Item<Customer>>(`/admin/customers/${encodeURIComponent(id)}`);

  return (
    <QueryBoundary query={result} notFound="This customer does not exist.">
      {(item) => <CustomerDetail id={id} customer={item.data} />}
    </QueryBoundary>
  );
}

function CustomerDetail({ id, customer }: { id: string; customer: Customer }) {
  const session = useAdminSession();

  const actions: PanelAction[] = [];
  if (can(session, "customers.suspend")) {
    if (customer.status === "active") {
      actions.push({
        key: "suspend",
        label: "Suspend customer",
        description: "They cannot sign in or use their card until reinstated.",
        danger: true,
        fields: reasonField,
        run: customerSuspensionAction.bind(null, id, "suspend"),
      });
    } else if (customer.status === "suspended") {
      actions.push({
        key: "reinstate",
        label: "Reinstate customer",
        fields: reasonField,
        run: customerSuspensionAction.bind(null, id, "reinstate"),
      });
    }
  }

  const name =
    [customer.first_name, customer.last_name].filter(Boolean).join(" ") || customer.email;

  return (
    <section>
      <BackLink href="/customers">All customers</BackLink>
      <PageHeader
        title={name}
        description={
          <span className="flex flex-wrap items-center gap-2">
            <StatusBadge status={customer.status} />
            <span>{customer.email}</span>
          </span>
        }
        actions={
          <>
            <LinkButton
              href={`/memberships?q=${encodeURIComponent(customer.email)}`}
              prefetch={false}
              variant="secondary"
            >
              <BadgeCheck className="size-4" aria-hidden />
              Memberships
            </LinkButton>
            {can(session, "memberships.create") && customer.status === "active" && (
              <LinkButton href={`/memberships/new?customer=${customer.id}`}>
                <Plus className="size-4" aria-hidden />
                Create membership
              </LinkButton>
            )}
          </>
        }
      />

      <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        <Card className="space-y-6">
          <div className="flex items-center gap-5">
            <div className="flex shrink-0 gap-4">
              <CustomerPhoto
                url={customer.verification_photo_url}
                label="Verification"
                name={name}
              />
              <CustomerPhoto url={customer.photo_url} label="Profile" name={name} />
            </div>
            <div className="min-w-0 flex-1">
              <StatStrip
                items={[
                  { label: "Status", value: <StatusBadge status={customer.status} /> },
                  {
                    label: "Last sign-in",
                    value: (
                      <span className="text-[14px]">{formatDateTime(customer.last_login_at)}</span>
                    ),
                  },
                  {
                    label: "Joined",
                    value: (
                      <span className="text-[14px]">{formatDateTime(customer.created_at)}</span>
                    ),
                  },
                ]}
              />
            </div>
          </div>
          <div className="border-t border-[var(--line)] pt-5">
            <DetailGroups
              groups={[
                {
                  title: "Contact",
                  items: [
                    ["Email", customer.email],
                    [
                      "Email verified",
                      customer.email_verified ? (
                        <StatusBadge status="verified" tone="good" />
                      ) : (
                        <StatusBadge status="not verified" tone="warn" />
                      ),
                    ],
                    ["Email verified on", formatDateTime(customer.email_verified_at)],
                    [
                      "Phone",
                      <span key="p" className="num">
                        {customer.phone ?? "—"}
                      </span>,
                    ],
                  ],
                },
                {
                  title: "Personal",
                  items: [
                    ["First name", customer.first_name ?? "—"],
                    ["Last name", customer.last_name ?? "—"],
                    [
                      "Nationality",
                      customer.nationality === "foreign"
                        ? "Foreign national"
                        : customer.nationality === "sri_lankan"
                          ? "Sri Lankan"
                          : "—",
                    ],
                    [
                      customer.nationality === "foreign" ? "Passport number" : "NIC number",
                      <span key="id" className="num">
                        {(customer.nationality === "foreign"
                          ? customer.passport_number
                          : customer.national_id) ?? "—"}
                      </span>,
                    ],
                    [
                      "Date of birth",
                      <span key="d" className="num">
                        {formatDate(customer.date_of_birth)}
                      </span>,
                    ],
                    ["Address", customer.address_line ?? "—"],
                    ["District", customer.district?.name ?? "—"],
                  ],
                },
                {
                  title: "Organization",
                  items: [
                    [
                      "Belongs to",
                      customer.organization ? (
                        customer.organization.is_platform ? (
                          customer.organization.name
                        ) : (
                          <Link
                            key="o"
                            href={`/organizations/${customer.organization.id}`}
                            className="hover:text-[var(--ac-bright)]"
                          >
                            {customer.organization.name}
                          </Link>
                        )
                      ) : (
                        "—"
                      ),
                    ],
                  ],
                },
                {
                  title: "Preferences & consent",
                  items: [
                    ["Marketing emails", customer.marketing_opt_in ? "Opted in" : "Opted out"],
                    ["Terms version", customer.consent_version ?? "—"],
                    ["Terms accepted", formatDateTime(customer.consented_at)],
                  ],
                },
                {
                  title: "Record",
                  items: [
                    [
                      "Customer ID",
                      <code key="i" className="num text-xs">
                        {customer.id}
                      </code>,
                    ],
                    ["Joined", formatDateTime(customer.created_at)],
                    ["Last updated", formatDateTime(customer.updated_at)],
                    ["Last sign-in", formatDateTime(customer.last_login_at)],
                  ],
                },
              ]}
            />
          </div>
          <div className="border-t border-[var(--line)] pt-5">
            <h3 className="mb-2 text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ac-bright)]">
              Memberships
            </h3>
            <MembershipList memberships={customer.memberships ?? []} />
          </div>
        </Card>

        <Panel title="Account actions" sub="Changes are logged in the audit trail.">
          <ActionPanel actions={actions} empty="No account actions available." />
        </Panel>
      </div>
    </section>
  );
}

const dateOnly = new Intl.DateTimeFormat("en-GB", { dateStyle: "medium", timeZone: "UTC" });

/** A `YYYY-MM-DD` date (no time, no zone) as "12 Apr 1990"; "—" when absent. */
function formatDate(ymd: string | null | undefined): string {
  if (!ymd) return "—";
  const date = new Date(`${ymd}T00:00:00Z`);
  return Number.isNaN(date.getTime()) ? ymd : dateOnly.format(date);
}

/** One of the customer's photos: the verification selfie (shown on card scans) or their own profile picture. */
function CustomerPhoto({ url, label, name }: { url?: string | null; label: string; name: string }) {
  return (
    <figure className="flex flex-col items-center gap-1.5">
      {url ? (
        // Plain <img>: a short-lived signed address from the API, loaded once, never cached.
        // eslint-disable-next-line @next/next/no-img-element
        <img
          src={url}
          alt={`${label} photo of ${name}`}
          width={80}
          height={80}
          className="size-20 rounded-full border border-[var(--line)] object-cover"
        />
      ) : (
        <div
          className="grid size-20 place-items-center rounded-full border border-dashed border-[var(--line)] text-[var(--tx-3)]"
          aria-label={`No ${label.toLowerCase()} photo`}
        >
          <UserRound className="size-8" aria-hidden />
        </div>
      )}
      <figcaption className="text-[10.5px] uppercase tracking-[0.06em] text-[var(--tx-2)]">
        {label}
      </figcaption>
    </figure>
  );
}

function MembershipList({ memberships }: { memberships: NonNullable<Customer["memberships"]> }) {
  if (!memberships.length) {
    return <p className="py-3 text-[12.5px] text-[var(--tx-3)]">No memberships yet.</p>;
  }
  return (
    <ul className="divide-y divide-[var(--line-soft)]">
      {memberships.map((m) => (
        <li key={m.id} className="flex flex-wrap items-center justify-between gap-3 py-2.5">
          <div className="min-w-0">
            <Link
              href={`/memberships/${m.id}`}
              prefetch={false}
              className="num text-[13.5px] font-semibold text-[var(--tx-0)] hover:text-[var(--ac-bright)]"
            >
              {m.membership_number}
            </Link>
            <p className="text-[12px] text-[var(--tx-2)]">
              {m.plan?.name ?? "—"}
              {m.card_number && <span className="num"> · Card {m.card_number}</span>}
            </p>
          </div>
          <div className="flex items-center gap-3 text-[12px] text-[var(--tx-2)]">
            <span>
              {formatDateTime(m.starts_at)} – {formatDateTime(m.expires_at)}
            </span>
            <StatusBadge status={m.status} />
          </div>
        </li>
      ))}
    </ul>
  );
}
