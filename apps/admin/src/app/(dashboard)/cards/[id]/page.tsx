import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { PageHeader } from "@/components/ui/PageHeader";
import { StatusBadge } from "@/components/ui/StatusBadge";
import { CardActions } from "@/features/cards/CardActions";
import type { CardHistory, CardRow } from "@/features/cards/types";
import { ApiError } from "@/lib/api/errors";
import { adminApi } from "@/lib/api/server";
import type { Item } from "@/lib/api/types";
import { can, requirePermission } from "@/lib/auth/session";
import { formatDateTime } from "@/lib/format";

export const metadata: Metadata = { title: "Card" };

export default async function CardPage({ params }: PageProps<"/cards/[id]">) {
  const session = await requirePermission("cards.view");
  const { id } = await params;
  const path = `/admin/cards/${encodeURIComponent(id)}`;

  let card: CardRow;
  let history: CardHistory;
  try {
    const [cardRes, historyRes] = await Promise.all([
      adminApi.get<Item<CardRow>>(path),
      adminApi.get<Item<CardHistory>>(`${path}/history`),
    ]);
    card = cardRes.data;
    history = historyRes.data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) notFound();
    throw error;
  }

  const details: [string, React.ReactNode][] = [
    ["Status", <StatusBadge key="s" status={card.status} />],
    [
      "Kind",
      <span key="k" className="capitalize">
        {card.kind}
      </span>,
    ],
    ["Batch", card.batch?.batch_code ?? "-"],
    [
      "Membership",
      card.membership ? (
        <span key="m">
          <span className="font-mono">{card.membership.membership_number}</span>
          {card.membership.member_name ? ` · ${card.membership.member_name}` : ""}
        </span>
      ) : (
        "-"
      ),
    ],
    ["Credential hint", card.credential_hint ? <code key="h">{card.credential_hint}</code> : "-"],
    ["Issued", formatDateTime(card.issued_at)],
    ["Assigned", formatDateTime(card.assigned_at)],
    ["Activated", formatDateTime(card.activated_at)],
  ];

  return (
    <section className="space-y-8">
      <div>
        <Link href="/cards" className="text-xs text-muted hover:text-foreground">
          ← All cards
        </Link>
        <PageHeader title={`Card ${card.card_number}`} />
        <dl className="grid max-w-2xl grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
          {details.map(([label, value]) => (
            <div key={label} className="contents">
              <dt className="text-muted">{label}</dt>
              <dd>{value}</dd>
            </div>
          ))}
        </dl>
      </div>

      <div>
        <h2 className="mb-3 text-base font-semibold">Actions</h2>
        <CardActions
          cardId={card.id}
          status={card.status}
          canAssign={can(session, "cards.assign")}
          canBlock={can(session, "cards.block")}
        />
      </div>

      <div className="grid gap-8 lg:grid-cols-2">
        <div>
          <h2 className="mb-3 text-base font-semibold">Holders</h2>
          {history.assignments.length === 0 ? (
            <p className="text-sm text-muted">This card has never been assigned.</p>
          ) : (
            <ul className="space-y-3 text-sm">
              {history.assignments.map((a) => (
                <li key={a.assigned_at} className="rounded-md border border-border p-3">
                  <p className="font-mono">{a.membership?.membership_number ?? "-"}</p>
                  <p className="text-xs text-muted">
                    {formatDateTime(a.assigned_at)} to{" "}
                    {a.unassigned_at ? formatDateTime(a.unassigned_at) : "now"}
                    {a.end_reason ? ` · ${a.end_reason}` : ""}
                  </p>
                  {a.reason && <p className="mt-1 text-xs">{a.reason}</p>}
                </li>
              ))}
            </ul>
          )}
        </div>
        <div>
          <h2 className="mb-3 text-base font-semibold">Lifecycle</h2>
          {history.events.length === 0 ? (
            <p className="text-sm text-muted">No events recorded.</p>
          ) : (
            <ul className="space-y-3 text-sm">
              {history.events.map((e) => (
                <li key={`${e.at}-${e.event}`} className="rounded-md border border-border p-3">
                  <p className="capitalize">{e.event.replace(/[_-]/g, " ")}</p>
                  <p className="text-xs text-muted">
                    {formatDateTime(e.at)}
                    {e.from_status || e.to_status
                      ? ` · ${e.from_status ?? "-"} to ${e.to_status ?? "-"}`
                      : ""}
                  </p>
                  {e.reason && <p className="mt-1 text-xs">{e.reason}</p>}
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
    </section>
  );
}
