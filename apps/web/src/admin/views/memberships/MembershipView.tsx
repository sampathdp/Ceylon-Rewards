"use client";

import { CreditCard } from "lucide-react";
import Link from "@/admin/components/ui/Link";
import { LinkButton } from "@/admin/components/ui/Button";
import { Card, Panel } from "@/admin/components/ui/Card";
import { BackLink, DetailGroups, StatStrip, Timeline } from "@/admin/components/ui/Detail";
import { Alert } from "@/admin/components/ui/Form";
import { ActionPanel, type PanelAction } from "@/admin/components/ui/ActionPanel";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { membershipAction } from "@/admin/features/memberships/actions";
import type { MembershipRow, Plan } from "@/admin/features/memberships/types";
import type { Item } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { formatDateTime, formatMoney } from "@/admin/lib/format";
import { useSlug } from "@/lib/use-slug";

const reasonField = [{ name: "reason", label: "Reason (optional)" }];

/** Whole days from now until the given time; negative once it has passed. */
function daysUntil(iso: string): number {
  return Math.ceil((new Date(iso).getTime() - Date.now()) / 86_400_000);
}

export function MembershipView() {
  const id = useSlug();
  const result = useAdminQuery<Item<MembershipRow>>(`/admin/memberships/${encodeURIComponent(id)}`);

  return (
    <QueryBoundary query={result} notFound="This membership does not exist.">
      {(item) => <MembershipDetail id={id} m={item.data} />}
    </QueryBoundary>
  );
}

function MembershipDetail({ id, m }: { id: string; m: MembershipRow }) {
  const session = useAdminSession();
  const canRenew =
    can(session, "memberships.renew") && (m.status === "active" || m.status === "expired");
  // Plans are only needed for the renew form.
  const plans = useAdminQuery<{ data: Plan[] }>(canRenew ? "/public/membership-plans" : null);

  const actions: PanelAction[] = [];
  if (can(session, "memberships.create") && m.status === "pending") {
    actions.push({
      key: "activate",
      label: "Activate",
      run: membershipAction.bind(null, id, "activate"),
    });
  }
  if (canRenew && plans.data) {
    actions.push({
      key: "renew",
      label: "Renew",
      fields: [
        {
          name: "plan_id",
          label: "Plan",
          options: plans.data.data.map((p) => ({
            value: p.id,
            label: `${p.name} · ${p.duration_months} months · ${formatMoney(p.price)}`,
          })),
        },
      ],
      run: membershipAction.bind(null, id, "renew"),
    });
  }
  if (can(session, "memberships.suspend")) {
    if (m.status === "active") {
      actions.push({
        key: "suspend",
        label: "Suspend",
        danger: true,
        fields: reasonField,
        run: membershipAction.bind(null, id, "suspend"),
      });
    } else if (m.status === "suspended") {
      actions.push({
        key: "reinstate",
        label: "Lift suspension",
        fields: reasonField,
        run: membershipAction.bind(null, id, "reinstate"),
      });
    }
  }

  const daysLeft = daysUntil(m.expires_at);

  return (
    <section>
      <BackLink href="/memberships">All memberships</BackLink>
      <PageHeader
        title={`Membership ${m.membership_number}`}
        description={
          <span className="flex flex-wrap items-center gap-2">
            <StatusBadge status={m.status} />
            {m.plan && <span>{m.plan.name}</span>}
          </span>
        }
        actions={
          <LinkButton
            href={`/cards?q=${encodeURIComponent(m.membership_number)}`}
            prefetch={false}
            variant="secondary"
          >
            <CreditCard className="size-4" aria-hidden />
            View cards
          </LinkButton>
        }
      />

      {!m.card_number && (m.status === "active" || m.status === "pending") && (
        <Alert tone="warn" className="mb-4">
          {m.status === "pending"
            ? "No card yet. The next unassigned card is given when this membership is activated."
            : "No card was assigned: there was no unassigned card in stock. Generate a card batch, then assign one from the Cards page."}
        </Alert>
      )}

      <div className="mb-4 grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        <Card className="space-y-6">
          <StatStrip
            items={[
              {
                label: "Starts",
                value: <span className="text-[14px]">{formatDateTime(m.starts_at)}</span>,
              },
              {
                label: "Expires",
                value: <span className="text-[14px]">{formatDateTime(m.expires_at)}</span>,
              },
              {
                label: daysLeft >= 0 ? "Days left" : "Expired",
                value: (
                  <span
                    className="num"
                    style={{
                      color:
                        daysLeft < 0 ? "var(--bad)" : daysLeft <= 30 ? "var(--warn)" : "var(--ok)",
                    }}
                  >
                    {daysLeft >= 0 ? daysLeft : `${-daysLeft} days ago`}
                  </span>
                ),
              },
            ]}
          />
          <div className="border-t border-[var(--line)] pt-5">
            <DetailGroups
              groups={[
                {
                  title: "Member",
                  items: [
                    [
                      "Customer",
                      m.customer ? (
                        <Link
                          key="c"
                          href={`/customers/${m.customer.id}`}
                          className="hover:text-[var(--ac-bright)]"
                        >
                          {m.customer.name ?? m.customer.email}
                        </Link>
                      ) : (
                        "—"
                      ),
                    ],
                    ["Email", m.customer?.email ?? "—"],
                  ],
                },
                {
                  title: "Membership",
                  items: [
                    ["Plan", m.plan?.name ?? "—"],
                    [
                      "Card",
                      m.card_number ? (
                        <span key="n" className="num">
                          {m.card_number}
                        </span>
                      ) : (
                        <span key="n" className="text-[var(--tx-3)]">
                          None
                        </span>
                      ),
                    ],
                    [
                      "ID (for card assignment)",
                      <code key="i" className="num text-xs">
                        {m.id}
                      </code>,
                    ],
                  ],
                },
              ]}
            />
          </div>
        </Card>

        <Panel title="Actions" sub="Each change is recorded in the status history.">
          <ActionPanel actions={actions} />
        </Panel>
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <Panel title="Renewals and purchases">
          <Timeline
            empty="None recorded."
            items={(m.renewals ?? []).map((r) => ({
              key: r.id,
              title: `${r.kind.replace(/[_-]/g, " ")} · ${formatMoney(r.price)}`,
              meta: `${formatDateTime(r.purchased_at)} · now expires ${formatDateTime(r.new_expires_at)}`,
              tone: "var(--ok)",
            }))}
          />
        </Panel>
        <Panel title="Status history">
          <Timeline
            empty="No changes recorded."
            items={(m.history ?? []).map((h) => ({
              key: `${h.at}-${h.to}`,
              title: `${h.from ?? "—"} → ${h.to}`,
              meta: formatDateTime(h.at),
              note: h.reason,
            }))}
          />
        </Panel>
      </div>
    </section>
  );
}
