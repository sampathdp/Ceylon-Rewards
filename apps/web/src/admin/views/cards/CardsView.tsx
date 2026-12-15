"use client";

import { useSearchParams } from "next/navigation";
import { Layers } from "lucide-react";
import Link from "@/admin/components/ui/Link";
import { LinkButton } from "@/admin/components/ui/Button";
import { DataTable, rowLink, subLine } from "@/admin/components/ui/DataTable";
import { ListFilters } from "@/admin/components/ui/ListFilters";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { Pagination } from "@/admin/components/ui/Pagination";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { CardInviteButton } from "@/admin/features/cards/CardInviteButton";
import { CARD_STATUSES, type CardRow, type CardSummary } from "@/admin/features/cards/types";
import { query } from "@/admin/lib/api/client";
import type { Page } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { formatDateTime } from "@/admin/lib/format";

export function CardsView() {
  const search = useSearchParams();
  const canInvite = can(useAdminSession(), "cards.assign");
  const params = {
    page: search.get("page") ?? undefined,
    status: search.get("status") ?? undefined,
    kind: search.get("kind") ?? undefined,
    batch: search.get("batch") ?? undefined,
    q: search.get("q") ?? undefined,
  };
  const filters = { status: params.status, kind: params.kind, batch: params.batch, q: params.q };

  const summaryQuery = useAdminQuery<{ data: CardSummary }>("/admin/cards/summary");
  const listQuery = useAdminQuery<Page<CardRow>>(
    `/admin/cards${query({ ...filters, page: params.page })}`,
  );
  const summary = summaryQuery.data?.data;

  return (
    <section>
      <PageHeader
        title="Cards"
        description={
          summary
            ? `${summary.total.toLocaleString("en-LK")} cards in total · ${(summary.by_status.unassigned ?? 0).toLocaleString("en-LK")} in stock`
            : "Physical member cards and their lifecycle."
        }
        actions={
          <LinkButton href="/card-batches" variant="secondary">
            <Layers className="size-4" aria-hidden />
            Card batches
          </LinkButton>
        }
      />
      <ListFilters
        basePath="/cards"
        statuses={CARD_STATUSES}
        counts={summary?.by_status}
        current={{ status: params.status, q: params.q }}
        keep={{ batch: params.batch, kind: params.kind }}
        searchPlaceholder="Card number, membership number, name or phone"
      />
      <QueryBoundary query={listQuery}>
        {(result) => (
          <DataTable
            rows={result.data}
            rowKey={(card) => card.id}
            empty="No cards match these filters."
            footer={<Pagination meta={result.meta} basePath="/cards" params={filters} />}
            columns={[
              {
                header: "Card",
                cell: (card) => (
                  <Link href={`/cards/${card.id}`} prefetch={false} className={`num ${rowLink}`}>
                    {card.card_number}
                  </Link>
                ),
              },
              { header: "Status", cell: (card) => <StatusBadge status={card.status} /> },
              { header: "Kind", cell: (card) => <span className="capitalize">{card.kind}</span> },
              {
                header: "Membership",
                cell: (card) =>
                  card.membership ? (
                    <span>
                      <span className="num text-[var(--tx-0)]">
                        {card.membership.membership_number}
                      </span>
                      {card.membership.member_name && (
                        <span className={subLine}>{card.membership.member_name}</span>
                      )}
                    </span>
                  ) : (
                    <span className="text-[var(--tx-3)]">—</span>
                  ),
              },
              {
                header: "Batch",
                cell: (card) =>
                  card.batch ? (
                    <span className="num">{card.batch.batch_code}</span>
                  ) : (
                    <span className="text-[var(--tx-3)]">—</span>
                  ),
              },
              { header: "Issued", cell: (card) => formatDateTime(card.issued_at) },
              {
                header: "Registration",
                align: "right",
                cell: (card) =>
                  card.status !== "unassigned" || !card.batch ? null : card.reserved ? (
                    <StatusBadge status="Link issued" tone="info" />
                  ) : canInvite ? (
                    <CardInviteButton
                      cardId={card.id}
                      cardNumber={card.card_number}
                      organization={card.batch.organization?.name}
                    />
                  ) : null,
              },
            ]}
          />
        )}
      </QueryBoundary>
    </section>
  );
}
