"use client";

import { useSearchParams } from "next/navigation";
import Link from "@/admin/components/ui/Link";
import { DataTable } from "@/admin/components/ui/DataTable";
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

  return (
    <QueryBoundary query={q}>
      {(result) => (
        <section>
          <PageHeader
            title="Card batches"
            description="Production runs of physical cards. Cards start unassigned and are given to members later."
            actions={
              can(session, "cards.batch") && (
                <Link
                  href="/card-batches/new"
                  className="rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-black hover:brightness-110"
                >
                  Generate batch
                </Link>
              )
            }
          />
          <DataTable
            rows={result.data}
            rowKey={(batch) => batch.id}
            empty="No batches yet. Generate one to start the manufacturing run."
            columns={[
              {
                header: "Batch",
                cell: (batch) => (
                  <Link
                    href={`/cards?batch=${batch.id}`}
                    prefetch={false}
                    className="font-mono text-accent hover:underline"
                  >
                    {batch.batch_code}
                  </Link>
                ),
              },
              { header: "Cards", align: "right", cell: (batch) => batch.generated_count },
              { header: "Manufacturer", cell: (batch) => batch.manufacturer ?? "-" },
              { header: "Status", cell: (batch) => <StatusBadge status={batch.status} /> },
              { header: "Created", cell: (batch) => formatDateTime(batch.created_at) },
              { header: "Exported", cell: (batch) => formatDateTime(batch.exported_at) },
              ...(can(session, "cards.batch")
                ? [
                    {
                      header: "Actions",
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
          <Pagination meta={result.meta} basePath="/card-batches" params={{}} />
        </section>
      )}
    </QueryBoundary>
  );
}
