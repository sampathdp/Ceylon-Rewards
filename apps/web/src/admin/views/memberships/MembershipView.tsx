"use client";

import Link from "@/admin/components/ui/Link";
import { ActionPanel, type PanelAction } from "@/admin/components/ui/ActionPanel";
import { DetailList } from "@/admin/components/ui/DetailList";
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

  return (
    <section className="space-y-8">
      <div>
        <Link href="/memberships" className="text-xs text-muted hover:text-foreground">
          ← All memberships
        </Link>
        <PageHeader title={`Membership ${m.membership_number}`} />
        <DetailList
          items={[
            ["Status", <StatusBadge key="s" status={m.status} />],
            [
              "Customer",
              m.customer ? (
                <Link
                  key="c"
                  href={`/customers/${m.customer.id}`}
                  className="text-accent hover:underline"
                >
                  {m.customer.name ?? m.customer.email} · {m.customer.email}
                </Link>
              ) : (
                "-"
              ),
            ],
            ["Plan", m.plan?.name ?? "-"],
            [
              "Card",
              m.card_number ? (
                <span key="n" className="font-mono">
                  {m.card_number}
                </span>
              ) : (
                <span key="n" className="text-muted">
                  None
                </span>
              ),
            ],
            ["Starts", formatDateTime(m.starts_at)],
            ["Expires", formatDateTime(m.expires_at)],
            ["ID (for card assignment)", <code key="i">{m.id}</code>],
          ]}
        />
        {!m.card_number && (m.status === "active" || m.status === "pending") && (
          <p
            role="status"
            className="mt-3 max-w-xl rounded-md border border-amber-500/30 bg-amber-500/10 p-3 text-sm text-amber-200"
          >
            {m.status === "pending"
              ? "No card yet. The next unassigned card is given when this membership is activated."
              : "No card was assigned: there was no unassigned card in stock. Generate a card batch, then assign one from the Cards page."}
          </p>
        )}
        <p className="mt-3 text-sm">
          <Link
            href={`/cards?q=${encodeURIComponent(m.membership_number)}`}
            prefetch={false}
            className="text-accent underline"
          >
            View cards
          </Link>
        </p>
      </div>

      <div>
        <h2 className="mb-3 text-base font-semibold">Actions</h2>
        <ActionPanel actions={actions} />
      </div>

      <div className="grid gap-8 lg:grid-cols-2">
        <div>
          <h2 className="mb-3 text-base font-semibold">Renewals and purchases</h2>
          {!m.renewals?.length ? (
            <p className="text-sm text-muted">None recorded.</p>
          ) : (
            <ul className="space-y-3 text-sm">
              {m.renewals.map((r) => (
                <li key={r.id} className="rounded-md border border-border p-3">
                  <p className="capitalize">
                    {r.kind.replace(/[_-]/g, " ")} · {formatMoney(r.price)}
                  </p>
                  <p className="text-xs text-muted">
                    {formatDateTime(r.purchased_at)} · now expires{" "}
                    {formatDateTime(r.new_expires_at)}
                  </p>
                </li>
              ))}
            </ul>
          )}
        </div>
        <div>
          <h2 className="mb-3 text-base font-semibold">Status history</h2>
          {!m.history?.length ? (
            <p className="text-sm text-muted">No changes recorded.</p>
          ) : (
            <ul className="space-y-3 text-sm">
              {m.history.map((h) => (
                <li key={`${h.at}-${h.to}`} className="rounded-md border border-border p-3">
                  <p className="capitalize">
                    {h.from ?? "-"} to {h.to}
                  </p>
                  <p className="text-xs text-muted">{formatDateTime(h.at)}</p>
                  {h.reason && <p className="mt-1 text-xs">{h.reason}</p>}
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
    </section>
  );
}
