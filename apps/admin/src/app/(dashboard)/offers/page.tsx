import type { Metadata } from "next";
import Link from "next/link";
import { DataTable } from "@/components/ui/DataTable";
import { PageHeader } from "@/components/ui/PageHeader";
import { Pagination } from "@/components/ui/Pagination";
import { StatusBadge } from "@/components/ui/StatusBadge";
import { OFFER_STATUSES, type OfferRow } from "@/features/offers/types";
import { adminApi, query } from "@/lib/api/server";
import type { Page } from "@/lib/api/types";
import { can, requirePermission } from "@/lib/auth/session";
import { formatDateTime } from "@/lib/format";

export const metadata: Metadata = { title: "Offers" };

type Params = { page?: string; status?: string; partner?: string };

export default async function OffersPage({ searchParams }: { searchParams: Promise<Params> }) {
  const session = await requirePermission("offers.view");
  const params = await searchParams;
  const filters = { status: params.status, partner: params.partner };
  const result = await adminApi.get<Page<OfferRow>>(
    `/admin/offers${query({ ...filters, page: params.page })}`,
  );

  return (
    <section>
      <PageHeader
        title="Offers"
        description={
          params.partner ? "Filtered to one partner." : "Benefits partners give to members."
        }
        actions={
          <>
            {params.partner && (
              <Link href="/offers" className="text-sm text-muted underline">
                Clear partner filter
              </Link>
            )}
            {can(session, "offers.create") && (
              <Link
                href={`/offers/new${query({ partner: params.partner })}`}
                className="rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-black hover:brightness-110"
              >
                Add offer
              </Link>
            )}
          </>
        }
      />
      <div className="mb-4 flex flex-wrap gap-2">
        {["", ...OFFER_STATUSES].map((status) => (
          <Link
            key={status || "all"}
            href={`/offers${query({ status, partner: params.partner })}`}
            prefetch={false}
            className={`rounded-full border px-3 py-1 text-xs capitalize ${(params.status ?? "") === status ? "border-accent text-accent" : "border-border text-muted hover:text-foreground"}`}
          >
            {status || "All"}
          </Link>
        ))}
      </div>
      <DataTable
        rows={result.data}
        rowKey={(o) => o.id}
        empty="No offers match these filters."
        columns={[
          {
            header: "Offer",
            cell: (o) => (
              <Link
                href={`/offers/${o.id}`}
                prefetch={false}
                className="text-accent hover:underline"
              >
                {o.title}
              </Link>
            ),
          },
          { header: "Partner", cell: (o) => o.partner?.business_name ?? "-" },
          { header: "Status", cell: (o) => <StatusBadge status={o.status} /> },
          { header: "Starts", cell: (o) => formatDateTime(o.starts_at) },
          { header: "Ends", cell: (o) => formatDateTime(o.ends_at) },
        ]}
      />
      <Pagination meta={result.meta} basePath="/offers" params={filters} />
    </section>
  );
}
