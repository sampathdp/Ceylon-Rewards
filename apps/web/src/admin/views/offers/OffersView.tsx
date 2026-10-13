"use client";

import { useSearchParams } from "next/navigation";
import Link from "@/admin/components/ui/Link";
import { DataTable } from "@/admin/components/ui/DataTable";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { Pagination } from "@/admin/components/ui/Pagination";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { OFFER_STATUSES, type OfferRow } from "@/admin/features/offers/types";
import { query } from "@/admin/lib/api/client";
import type { Page } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { formatDateTime } from "@/admin/lib/format";

export function OffersView() {
  const session = useAdminSession();
  const params = useSearchParams();
  const status = params.get("status") ?? undefined;
  const partner = params.get("partner") ?? undefined;
  const filters = { status, partner };
  const result = useAdminQuery<Page<OfferRow>>(
    `/admin/offers${query({ ...filters, page: params.get("page") ?? undefined })}`,
  );

  return (
    <section>
      <PageHeader
        title="Offers"
        description={partner ? "Filtered to one partner." : "Benefits partners give to members."}
        actions={
          <>
            {partner && (
              <Link href="/offers" className="text-sm text-muted underline">
                Clear partner filter
              </Link>
            )}
            {can(session, "offers.create") && (
              <Link
                href={`/offers/new${query({ partner })}`}
                className="rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-black hover:brightness-110"
              >
                Add offer
              </Link>
            )}
          </>
        }
      />
      <div className="mb-4 flex flex-wrap gap-2">
        {["", ...OFFER_STATUSES].map((s) => (
          <Link
            key={s || "all"}
            href={`/offers${query({ status: s, partner })}`}
            prefetch={false}
            className={`rounded-full border px-3 py-1 text-xs capitalize ${(status ?? "") === s ? "border-accent text-accent" : "border-border text-muted hover:text-foreground"}`}
          >
            {s || "All"}
          </Link>
        ))}
      </div>
      <QueryBoundary query={result}>
        {(page) => (
          <>
            <DataTable
              rows={page.data}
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
            <Pagination meta={page.meta} basePath="/offers" params={filters} />
          </>
        )}
      </QueryBoundary>
    </section>
  );
}
