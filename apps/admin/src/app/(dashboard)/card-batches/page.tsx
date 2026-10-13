import type { Metadata } from "next";
import Link from "next/link";
import { DataTable } from "@/components/ui/DataTable";
import { PageHeader } from "@/components/ui/PageHeader";
import { Pagination } from "@/components/ui/Pagination";
import { StatusBadge } from "@/components/ui/StatusBadge";
import { DeleteBatchButton } from "@/features/cards/DeleteBatchButton";
import type { CardBatch } from "@/features/cards/types";
import { adminApi, query } from "@/lib/api/server";
import type { Page } from "@/lib/api/types";
import { can, requirePermission } from "@/lib/auth/session";
import { formatDateTime } from "@/lib/format";

export const metadata: Metadata = { title: "Card batches" };

export default async function CardBatchesPage({
  searchParams,
}: {
  searchParams: Promise<{ page?: string }>;
}) {
  const session = await requirePermission("cards.view");
  const { page } = await searchParams;
  const result = await adminApi.get<Page<CardBatch>>(`/admin/card-batches${query({ page })}`);

  return (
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
  );
}
