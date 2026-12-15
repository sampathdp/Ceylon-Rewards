"use client";

import { CreditCard } from "lucide-react";
import Link from "@/admin/components/ui/Link";
import { Card, Panel } from "@/admin/components/ui/Card";
import { BackLink, DetailGroups, StatStrip, Timeline } from "@/admin/components/ui/Detail";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { CardActions } from "@/admin/features/cards/CardActions";
import { CardInviteButton } from "@/admin/features/cards/CardInviteButton";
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
      {(cardRes) => {
        const card = cardRes.data;
        return (
          <section>
            <BackLink href="/cards">All cards</BackLink>
            <PageHeader
              title={`Card ${card.card_number}`}
              icon={CreditCard}
              description={
                <span className="flex flex-wrap items-center gap-2">
                  <StatusBadge status={card.status} />
                  <span className="capitalize">{card.kind} card</span>
                </span>
              }
            />

            <div className="mb-4 grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
              <Card className="space-y-6">
                <StatStrip
                  items={[
                    {
                      label: "Issued",
                      value: <span className="text-[14px]">{formatDateTime(card.issued_at)}</span>,
                    },
                    {
                      label: "Assigned",
                      value: (
                        <span className="text-[14px]">{formatDateTime(card.assigned_at)}</span>
                      ),
                    },
                    {
                      label: "Activated",
                      value: (
                        <span className="text-[14px]">{formatDateTime(card.activated_at)}</span>
                      ),
                    },
                  ]}
                />
                <div className="border-t border-[var(--line)] pt-5">
                  <DetailGroups
                    groups={[
                      {
                        title: "Card",
                        items: [
                          [
                            "Number",
                            <span key="n" className="num">
                              {card.card_number}
                            </span>,
                          ],
                          [
                            "Kind",
                            <span key="k" className="capitalize">
                              {card.kind}
                            </span>,
                          ],
                          [
                            "Batch",
                            card.batch ? (
                              <Link
                                key="b"
                                href={`/cards?batch=${card.batch.id}`}
                                prefetch={false}
                                className="num hover:text-[var(--ac-bright)]"
                              >
                                {card.batch.batch_code}
                              </Link>
                            ) : (
                              "—"
                            ),
                          ],
                          [
                            "Credential hint",
                            card.credential_hint ? (
                              <code key="h" className="num text-xs">
                                {card.credential_hint}
                              </code>
                            ) : (
                              "—"
                            ),
                          ],
                        ],
                      },
                      {
                        title: "Holder",
                        items: [
                          [
                            "Membership",
                            card.membership ? (
                              <span key="m" className="num">
                                {card.membership.membership_number}
                              </span>
                            ) : (
                              "—"
                            ),
                          ],
                          ["Member", card.membership?.member_name ?? "—"],
                        ],
                      },
                    ]}
                  />
                </div>
              </Card>

              <Panel title="Card actions" sub="Each change is recorded in the lifecycle.">
                <CardActions
                  cardId={card.id}
                  status={card.status}
                  canAssign={can(session, "cards.assign")}
                  canBlock={can(session, "cards.block")}
                />
                {card.status === "unassigned" && card.batch && can(session, "cards.assign") && (
                  <div className="mt-4 space-y-2 border-t border-[var(--line)] pt-4">
                    <p className="text-[12.5px] text-[var(--tx-2)]">
                      {card.reserved
                        ? "A registration link holds this card. Revoke it in the organization's Invites tab to free the card."
                        : "Send this card's registration link: whoever registers with it gets this card."}
                    </p>
                    {!card.reserved && (
                      <CardInviteButton
                        cardId={card.id}
                        cardNumber={card.card_number}
                        organization={card.batch.organization?.name}
                      />
                    )}
                  </div>
                )}
              </Panel>
            </div>

            <QueryBoundary query={historyQuery} notFound="This card does not exist.">
              {(historyRes) => {
                const history = historyRes.data;
                return (
                  <div className="grid gap-4 lg:grid-cols-2">
                    <Panel title="Holders" sub="Memberships this card was assigned to">
                      <Timeline
                        empty="This card has never been assigned."
                        items={history.assignments.map((a) => ({
                          key: a.assigned_at,
                          title: (
                            <span className="num normal-case">
                              {a.membership?.membership_number ?? "—"}
                            </span>
                          ),
                          meta: `${formatDateTime(a.assigned_at)} → ${a.unassigned_at ? formatDateTime(a.unassigned_at) : "now"}${a.end_reason ? ` · ${a.end_reason}` : ""}`,
                          note: a.reason,
                          tone: a.unassigned_at ? "var(--tx-3)" : "var(--ok)",
                        }))}
                      />
                    </Panel>
                    <Panel title="Lifecycle" sub="Status changes, newest last">
                      <Timeline
                        empty="No events recorded."
                        items={history.events.map((e) => ({
                          key: `${e.at}-${e.event}`,
                          title: e.event.replace(/[_-]/g, " "),
                          meta: `${formatDateTime(e.at)}${e.from_status || e.to_status ? ` · ${e.from_status ?? "—"} → ${e.to_status ?? "—"}` : ""}`,
                          note: e.reason,
                        }))}
                      />
                    </Panel>
                  </div>
                );
              }}
            </QueryBoundary>
          </section>
        );
      }}
    </QueryBoundary>
  );
}
