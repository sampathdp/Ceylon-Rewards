"use client";

import { useRouter, useSearchParams } from "next/navigation";
import Link from "@/admin/components/ui/Link";
import { DataTable } from "@/admin/components/ui/DataTable";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { Pagination } from "@/admin/components/ui/Pagination";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { CARD_STATUSES, type CardRow, type CardSummary } from "@/admin/features/cards/types";
import { query } from "@/admin/lib/api/client";
import type { Page } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { formatDateTime } from "@/admin/lib/format";
import { submitFilters } from "@/admin/lib/get-form";

export function CardsView() {
  const router = useRouter();
  const search = useSearchParams();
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

  return (
    <QueryBoundary query={summaryQuery}>
      {(summary) => (
        <QueryBoundary query={listQuery}>
          {(result) => (
            <section>
              <PageHeader title="Cards" description={`${summary.data.total} cards in total.`} />

              <div className="mb-4 flex flex-wrap gap-2">
                <Link
                  href="/cards"
                  prefetch={false}
                  className={`rounded-full border px-3 py-1 text-xs ${params.status ? "border-border text-muted" : "border-accent text-accent"}`}
                >
                  All
                </Link>
                {CARD_STATUSES.map((status) => (
                  <Link
                    key={status}
                    href={`/cards${query({ status, batch: params.batch })}`}
                    prefetch={false}
                    className={`rounded-full border px-3 py-1 text-xs capitalize tabular-nums ${params.status === status ? "border-accent text-accent" : "border-border text-muted hover:text-foreground"}`}
                  >
                    {status} · {summary.data.by_status[status]}
                  </Link>
                ))}
              </div>

              <form
                onSubmit={submitFilters("/cards", router.push)}
                className="mb-4 flex max-w-md gap-2"
              >
                {params.status && <input type="hidden" name="status" value={params.status} />}
                {params.batch && <input type="hidden" name="batch" value={params.batch} />}
                <label htmlFor="card-search" className="sr-only">
                  Search cards
                </label>
                <input
                  id="card-search"
                  name="q"
                  defaultValue={params.q}
                  minLength={2}
                  placeholder="Card number, membership number, name or phone"
                  className="w-full rounded-md border border-border bg-background px-3 py-2 text-sm outline-none focus:border-accent"
                />
                <button
                  type="submit"
                  className="rounded-md border border-border bg-elevated px-3 text-sm"
                >
                  Search
                </button>
              </form>

              <DataTable
                rows={result.data}
                rowKey={(card) => card.id}
                empty="No cards match these filters."
                columns={[
                  {
                    header: "Card",
                    cell: (card) => (
                      <Link
                        href={`/cards/${card.id}`}
                        prefetch={false}
                        className="font-mono text-accent hover:underline"
                      >
                        {card.card_number}
                      </Link>
                    ),
                  },
                  { header: "Status", cell: (card) => <StatusBadge status={card.status} /> },
                  {
                    header: "Kind",
                    cell: (card) => <span className="capitalize">{card.kind}</span>,
                  },
                  {
                    header: "Membership",
                    cell: (card) =>
                      card.membership ? (
                        <span>
                          <span className="font-mono">{card.membership.membership_number}</span>
                          {card.membership.member_name && (
                            <span className="block text-xs text-muted">
                              {card.membership.member_name}
                            </span>
                          )}
                        </span>
                      ) : (
                        "-"
                      ),
                  },
                  { header: "Batch", cell: (card) => card.batch?.batch_code ?? "-" },
                  { header: "Issued", cell: (card) => formatDateTime(card.issued_at) },
                ]}
              />
              <Pagination meta={result.meta} basePath="/cards" params={filters} />
            </section>
          )}
        </QueryBoundary>
      )}
    </QueryBoundary>
  );
}
