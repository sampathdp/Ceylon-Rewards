import type { Metadata } from "next";
import Link from "next/link";
import { DataTable } from "@/components/ui/DataTable";
import { PageHeader } from "@/components/ui/PageHeader";
import { Pagination } from "@/components/ui/Pagination";
import { StatusBadge } from "@/components/ui/StatusBadge";
import { CARD_STATUSES, type CardRow, type CardSummary } from "@/features/cards/types";
import { adminApi, query } from "@/lib/api/server";
import type { Page } from "@/lib/api/types";
import { requirePermission } from "@/lib/auth/session";
import { formatDateTime } from "@/lib/format";

export const metadata: Metadata = { title: "Cards" };

type Params = { page?: string; status?: string; kind?: string; batch?: string; q?: string };

export default async function CardsPage({ searchParams }: { searchParams: Promise<Params> }) {
  await requirePermission("cards.view");
  const params = await searchParams;
  const filters = { status: params.status, kind: params.kind, batch: params.batch, q: params.q };

  const [summary, result] = await Promise.all([
    adminApi.get<{ data: CardSummary }>("/admin/cards/summary"),
    adminApi.get<Page<CardRow>>(`/admin/cards${query({ ...filters, page: params.page })}`),
  ]);

  return (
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

      <form method="get" className="mb-4 flex max-w-md gap-2">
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
        <button type="submit" className="rounded-md border border-border bg-elevated px-3 text-sm">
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
          { header: "Kind", cell: (card) => <span className="capitalize">{card.kind}</span> },
          {
            header: "Membership",
            cell: (card) =>
              card.membership ? (
                <span>
                  <span className="font-mono">{card.membership.membership_number}</span>
                  {card.membership.member_name && (
                    <span className="block text-xs text-muted">{card.membership.member_name}</span>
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
  );
}
