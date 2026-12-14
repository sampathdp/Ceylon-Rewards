"use client";

import { useSearchParams } from "next/navigation";
import { Plus } from "lucide-react";
import Link from "@/admin/components/ui/Link";
import { LinkButton } from "@/admin/components/ui/Button";
import { DataTable, rowLink, subLine } from "@/admin/components/ui/DataTable";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { Pagination } from "@/admin/components/ui/Pagination";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { DeleteBatchButton } from "@/admin/features/cards/DeleteBatchButton";
import type { CardBatch } from "@/admin/features/cards/types";
import { query } from "@/admin/lib/api/client";
import type { Page } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { formatDateTime } from "@/admin/lib/format";

export function CardBatchesView() {
  const session = useAdminSession();
  const page = useSearchParams().get("page") ?? undefined;
  const q = useAdminQuery<Page<CardBatch>>(`/admin/card-batches${query({ page })}`);
  const canBatch = can(session, "cards.batch");

  return (
    <section>
      <PageHeader
        title="Card batches"
        description="Production runs of physical cards. Cards start unassigned and are given to members later."
        actions={
          canBatch && (
            <LinkButton href="/card-batches/new">
              <Plus className="size-4" aria-hidden />
              Generate batch
            </LinkButton>
          )
        }
      />
      <QueryBoundary query={q}>
        {(result) => (
          <DataTable
            rows={result.data}
            rowKey={(batch) => batch.id}
            empty="No batches yet. Generate one to start the manufacturing run."
            footer={<Pagination meta={result.meta} basePath="/card-batches" params={{}} />}
            columns={[
              {
                header: "Batch",
                cell: (batch) => (
                  <Link
                    href={`/cards?batch=${batch.id}`}
                    prefetch={false}
                    className={`num ${rowLink}`}
                  >
                    {batch.batch_code}
                    <span className={subLine}>View cards</span>
                  </Link>
                ),
              },
              {
                header: "Organization",
                cell: (batch) =>
                  batch.organization?.name ?? <span className="text-[var(--tx-3)]">—</span>,
              },
              {
                header: "Cards",
                align: "right",
                cell: (batch) => batch.generated_count.toLocaleString("en-LK"),
              },
              {
                header: "Manufacturer",
                cell: (batch) =>
                  batch.manufacturer ?? <span className="text-[var(--tx-3)]">—</span>,
              },
              { header: "Status", cell: (batch) => <StatusBadge status={batch.status} /> },
              { header: "Created", cell: (batch) => formatDateTime(batch.created_at) },
              { header: "Exported", cell: (batch) => formatDateTime(batch.exported_at) },
              ...(canBatch
                ? [
                    {
                      header: "",
                      align: "right" as const,
                      cell: (batch: CardBatch) => (
                        <DeleteBatchButton
                          id={batch.id}
                          code={batch.batch_code}
                          cards={batch.generated_count}
                        />
                      ),
                    },
                  ]
                : []),
            ]}
          />
        )}
      </QueryBoundary>
    </section>
  );
}
