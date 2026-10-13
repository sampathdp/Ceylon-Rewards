"use client";

import type { ReactNode } from "react";
import Link from "@/admin/components/ui/Link";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { CardActions } from "@/admin/features/cards/CardActions";
import type { CardHistory, CardRow } from "@/admin/features/cards/types";
import type { Item } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { formatDateTime } from "@/admin/lib/format";
import { useSlug } from "@/lib/use-slug";

export function CardView() {
  const session = useAdminSession();
  const id = useSlug();
  const path = `/admin/cards/${encodeURIComponent(id)}`;
  const cardQuery = useAdminQuery<Item<CardRow>>(path);
  const historyQuery = useAdminQuery<Item<CardHistory>>(`${path}/history`);

  return (
    <QueryBoundary query={cardQuery} notFound="This card does not exist.">
      {(cardRes) => (
        <QueryBoundary query={historyQuery} notFound="This card does not exist.">
          {(historyRes) => {
            const card = cardRes.data;
            const history = historyRes.data;

            const details: [string, ReactNode][] = [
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
              [
                "Credential hint",
                card.credential_hint ? <code key="h">{card.credential_hint}</code> : "-",
              ],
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
                          <li
                            key={`${e.at}-${e.event}`}
                            className="rounded-md border border-border p-3"
                          >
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
          }}
        </QueryBoundary>
      )}
    </QueryBoundary>
  );
}
