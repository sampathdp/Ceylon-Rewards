"use client";

import type { ReactNode } from "react";
import {
  AlertTriangle,
  ArrowRight,
  BadgeCheck,
  CalendarClock,
  CreditCard,
  ScanLine,
  ShieldCheck,
  Store,
  Tag,
  UserX,
  Users,
  type LucideIcon,
} from "lucide-react";
import Link from "@/admin/components/ui/Link";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { C, Empty, Eyebrow, Kpi, Panel } from "@/admin/components/ui/Card";
import { Donut, Gauge, HBars, Ring, StackBar } from "@/admin/components/ui/charts";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import type { Item } from "@/admin/lib/api/types";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import type { Permission } from "@/admin/lib/auth/permissions";

type Dashboard = {
  customers: { total: number; suspended: number };
  memberships: {
    active: number;
    pending: number;
    suspended: number;
    expiring_soon: number;
    expiring_window_days: number;
  };
  cards: { total: number; by_status: Record<string, number> };
  partners: { active: number; draft: number };
  offers: { active: number; draft: number };
  verifications: { last_24h: number; last_7d: number; valid_last_7d: number };
};

type Session = ReturnType<typeof useAdminSession>;

const pct = (a: number, b: number) => (b > 0 ? (a / b) * 100 : 0);

/** Date (YYYY-MM-DD) the given number of days from now, for the list filter behind a figure. */
function expiryCutoff(days: number): string {
  return new Date(Date.now() + days * 86_400_000).toISOString().slice(0, 10);
}

function today(): string {
  return new Date().toLocaleDateString("en-GB", {
    weekday: "long",
    day: "2-digit",
    month: "long",
    year: "numeric",
  });
}

function Grid({ cols, children }: { cols: string; children: ReactNode }) {
  return (
    <div className="mb-4 grid gap-4" style={{ gridTemplateColumns: cols }}>
      {children}
    </div>
  );
}

export function DashboardView() {
  const session = useAdminSession();
  const query = useAdminQuery<Item<Dashboard>>("/admin/dashboard");

  const actions = (
    <>
      {can(session, "memberships.create") && (
        <Link
          href="/memberships/new"
          className="inline-flex min-h-9 items-center gap-2 rounded-lg border border-[var(--line)] bg-[var(--bg-2)] px-3.5 text-[13.5px] font-semibold hover:bg-[var(--bg-3)]"
        >
          New membership
        </Link>
      )}
      {can(session, "customers.create") && (
        <Link
          href="/customers/new"
          className="inline-flex min-h-9 items-center gap-2 rounded-lg bg-[var(--ac)] px-3.5 text-[13.5px] font-semibold text-[var(--on-ac)] shadow-[0_2px_10px_-2px_var(--ac-line)] hover:brightness-110"
        >
          Add customer <ArrowRight className="size-4" aria-hidden />
        </Link>
      )}
    </>
  );

  return (
    <section>
      <PageHeader crumbs="Overview" title="Dashboard" description={today()} actions={actions} />
      <QueryBoundary query={query}>
        {(result) => <Overview d={result.data} session={session} />}
      </QueryBoundary>
    </section>
  );
}

type Attention = {
  icon: LucideIcon;
  label: string;
  value: number;
  href: string;
  permission: Permission;
  tone: string;
};

function Overview({ d, session }: { d: Dashboard; session: Session }) {
  const show = (p: Permission) => can(session, p);
  const cards = d.cards.by_status;
  const m = d.memberships;
  const membershipTotal = m.active + m.pending + m.suspended;
  const activeShare = pct(m.active, membershipTotal);
  const scanValid = pct(d.verifications.valid_last_7d, d.verifications.last_7d);
  const cardActive = pct(cards.active ?? 0, d.cards.total);
  const issued = d.cards.total - (cards.unassigned ?? 0);

  const attention = (
    [
      {
        icon: CalendarClock,
        label: `Memberships expiring in ${m.expiring_window_days} days`,
        value: m.expiring_soon,
        href: `/memberships?status=active&expires_before=${expiryCutoff(m.expiring_window_days)}`,
        permission: "memberships.view",
        tone: C.amber,
      },
      {
        icon: BadgeCheck,
        label: "Memberships waiting for activation",
        value: m.pending,
        href: "/memberships?status=pending",
        permission: "memberships.view",
        tone: C.amber,
      },
      {
        icon: CreditCard,
        label: "Blocked cards",
        value: cards.blocked ?? 0,
        href: "/cards?status=blocked",
        permission: "cards.view",
        tone: C.red,
      },
      {
        icon: AlertTriangle,
        label: "Lost cards",
        value: cards.lost ?? 0,
        href: "/cards?status=lost",
        permission: "cards.view",
        tone: C.red,
      },
      {
        icon: UserX,
        label: "Suspended customers",
        value: d.customers.suspended,
        href: "/customers?status=suspended",
        permission: "customers.view",
        tone: C.red,
      },
      {
        icon: Tag,
        label: "Draft offers not yet published",
        value: d.offers.draft,
        href: "/offers?status=draft",
        permission: "offers.view",
        tone: C.blue,
      },
      {
        icon: Store,
        label: "Draft partners",
        value: d.partners.draft,
        href: "/partners?status=draft",
        permission: "partners.view",
        tone: C.blue,
      },
    ] satisfies Attention[]
  ).filter((a) => show(a.permission));

  const cardOrder: [string, string][] = [
    ["active", C.green],
    ["pending", C.amber],
    ["unassigned", C.blue],
    ["blocked", C.red],
    ["lost", C.violet],
    ["replaced", C.grey],
  ];

  return (
    <div>
      {/* headline figures */}
      <Grid cols="repeat(auto-fit, minmax(210px, 1fr))">
        {show("customers.view") && (
          <Kpi
            icon={Users}
            label="Customers"
            value={d.customers.total}
            tone="gold"
            href="/customers"
            note={`${d.customers.suspended} suspended`}
          />
        )}
        {show("memberships.view") && (
          <Kpi
            icon={BadgeCheck}
            label="Active memberships"
            value={m.active}
            tone="green"
            href="/memberships?status=active"
            note={`${activeShare.toFixed(0)}% of ${membershipTotal.toLocaleString("en-LK")} on record`}
            visual={<Ring value={activeShare} color={C.green} />}
          />
        )}
        {show("cards.view") && (
          <Kpi
            icon={CreditCard}
            label="Cards"
            value={d.cards.total}
            tone="blue"
            href="/cards"
            note={`${(cards.active ?? 0).toLocaleString("en-LK")} active · ${(cards.unassigned ?? 0).toLocaleString("en-LK")} in stock`}
            visual={<Ring value={cardActive} color={C.blue} />}
          />
        )}
        {show("partners.view") && (
          <Kpi
            icon={Store}
            label="Active partners"
            value={d.partners.active}
            tone="teal"
            href="/partners?status=active"
            note={`${d.partners.draft} in draft`}
          />
        )}
        {show("offers.view") && (
          <Kpi
            icon={Tag}
            label="Active offers"
            value={d.offers.active}
            tone="violet"
            href="/offers?status=active"
            note={`${d.offers.draft} in draft`}
          />
        )}
        {show("verification-logs.view") && (
          <Kpi
            icon={ScanLine}
            label="Card scans (24 h)"
            value={d.verifications.last_24h}
            tone="amber"
            href="/verification-logs"
            note={`${d.verifications.last_7d.toLocaleString("en-LK")} in the last 7 days`}
          />
        )}
      </Grid>

      {/* health gauges + attention */}
      <Grid cols="repeat(auto-fit, minmax(260px, 1fr))">
        {show("memberships.view") && (
          <Panel title="Membership health" sub="Active ÷ active, pending and suspended">
            <div className="flex justify-center">
              {membershipTotal ? (
                <Gauge
                  value={activeShare}
                  color={activeShare >= 80 ? C.green : activeShare >= 60 ? C.amber : C.red}
                  label={activeShare >= 80 ? "Healthy" : activeShare >= 60 ? "Watch" : "Needs work"}
                />
              ) : (
                <Empty text="No memberships yet" />
              )}
            </div>
          </Panel>
        )}
        {show("verification-logs.view") && (
          <Panel title="Scan success" sub="Valid scans ÷ all scans, last 7 days">
            <div className="flex justify-center">
              {d.verifications.last_7d ? (
                <Gauge
                  value={scanValid}
                  color={scanValid >= 90 ? C.green : scanValid >= 75 ? C.amber : C.red}
                  label={`${d.verifications.valid_last_7d.toLocaleString("en-LK")} of ${d.verifications.last_7d.toLocaleString("en-LK")} valid`}
                />
              ) : (
                <Empty text="No scans in the last 7 days" />
              )}
            </div>
          </Panel>
        )}
        <Panel title="Needs attention" sub="Open a row to see the records">
          {attention.some((a) => a.value > 0) ? (
            <ul className="flex flex-col">
              {attention
                .filter((a) => a.value > 0)
                .map((a) => (
                  <li key={a.label}>
                    <Link
                      href={a.href}
                      prefetch={false}
                      className="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-[7px] text-[12.5px] hover:bg-[var(--bg-2)]"
                    >
                      <span className="flex min-w-0 items-center gap-2 text-[var(--tx-1)]">
                        <a.icon className="size-4 shrink-0" style={{ color: a.tone }} aria-hidden />
                        <span className="truncate">{a.label}</span>
                      </span>
                      <span className="num font-semibold">{a.value.toLocaleString("en-LK")}</span>
                    </Link>
                  </li>
                ))}
            </ul>
          ) : (
            <div className="flex flex-col items-center gap-2 py-6 text-[12.5px] text-[var(--tx-2)]">
              <ShieldCheck className="size-7 text-[var(--ok)]" aria-hidden />
              Nothing needs attention right now.
            </div>
          )}
        </Panel>
      </Grid>

      {/* mix */}
      <Eyebrow>Members &amp; cards</Eyebrow>
      <Grid cols="repeat(auto-fit, minmax(300px, 1fr))">
        {show("cards.view") && (
          <Panel
            title="Cards by status"
            sub={`${issued.toLocaleString("en-LK")} issued of ${d.cards.total.toLocaleString("en-LK")}`}
          >
            <Donut
              data={cardOrder.map(([status, color]) => ({
                label: status,
                value: cards[status] ?? 0,
                color,
              }))}
              center={d.cards.total.toLocaleString("en-LK")}
              centerLabel="cards"
            />
          </Panel>
        )}
        {show("memberships.view") && (
          <Panel
            title="Membership book"
            sub={`${membershipTotal.toLocaleString("en-LK")} live memberships`}
          >
            <StackBar
              parts={[
                { label: "Active", value: m.active, color: C.green },
                { label: "Pending", value: m.pending, color: C.amber },
                { label: "Suspended", value: m.suspended, color: C.red },
              ]}
            />
            <div className="mt-3.5 flex items-center justify-between border-t border-[var(--line-soft)] pt-3 text-[12.5px]">
              <span className="text-[var(--tx-2)]">Expiring in {m.expiring_window_days} days</span>
              <span
                className="num font-semibold"
                style={{ color: m.expiring_soon ? C.amber : C.green }}
              >
                {m.expiring_soon.toLocaleString("en-LK")}
              </span>
            </div>
          </Panel>
        )}
        {(show("partners.view") || show("offers.view")) && (
          <Panel title="Partner network" sub="Published vs draft">
            <HBars
              rows={[
                ...(show("partners.view")
                  ? [
                      { name: "Active partners", value: d.partners.active, color: C.teal },
                      { name: "Draft partners", value: d.partners.draft, color: C.grey },
                    ]
                  : []),
                ...(show("offers.view")
                  ? [
                      { name: "Active offers", value: d.offers.active, color: C.violet },
                      { name: "Draft offers", value: d.offers.draft, color: C.grey },
                    ]
                  : []),
              ]}
            />
          </Panel>
        )}
      </Grid>
    </div>
  );
}
