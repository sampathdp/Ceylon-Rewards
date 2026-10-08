import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { ActionPanel, type PanelAction } from "@/components/ui/ActionPanel";
import { DetailList } from "@/components/ui/DetailList";
import { PageHeader } from "@/components/ui/PageHeader";
import { StatusBadge } from "@/components/ui/StatusBadge";
import { membershipAction } from "@/features/memberships/actions";
import type { MembershipRow, Plan } from "@/features/memberships/types";
import { ApiError } from "@/lib/api/errors";
import { adminApi } from "@/lib/api/server";
import type { Item } from "@/lib/api/types";
import { can, requirePermission } from "@/lib/auth/session";
import { formatDateTime } from "@/lib/format";
import { formatMoney } from "@/lib/format";

export const metadata: Metadata = { title: "Membership" };

const reasonField = [{ name: "reason", label: "Reason (optional)" }];

export default async function MembershipPage({ params }: PageProps<"/memberships/[id]">) {
  const session = await requirePermission("memberships.view");
  const { id } = await params;

  let m: MembershipRow;
  try {
    m = (await adminApi.get<Item<MembershipRow>>(`/admin/memberships/${encodeURIComponent(id)}`))
      .data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) notFound();
    throw error;
  }

  const actions: PanelAction[] = [];
  if (can(session, "memberships.create") && m.status === "pending") {
    actions.push({
      key: "activate",
      label: "Activate",
      run: membershipAction.bind(null, id, "activate"),
    });
  }
  if (can(session, "memberships.renew") && (m.status === "active" || m.status === "expired")) {
    const plans = await adminApi.get<{ data: Plan[] }>("/public/membership-plans");
    actions.push({
      key: "renew",
      label: "Renew",
      fields: [
        {
          name: "plan_id",
          label: "Plan",
          options: plans.data.map((p) => ({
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
            ["Starts", formatDateTime(m.starts_at)],
            ["Expires", formatDateTime(m.expires_at)],
            ["ID (for card assignment)", <code key="i">{m.id}</code>],
          ]}
        />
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
