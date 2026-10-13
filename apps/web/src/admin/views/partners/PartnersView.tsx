"use client";

import { useSearchParams } from "next/navigation";
import Link from "@/admin/components/ui/Link";
import { DataTable } from "@/admin/components/ui/DataTable";
import { ListFilters } from "@/admin/components/ui/ListFilters";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { Pagination } from "@/admin/components/ui/Pagination";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { PARTNER_STATUSES, type PartnerRow } from "@/admin/features/partners/types";
import { query } from "@/admin/lib/api/client";
import type { Page } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { formatDateTime } from "@/admin/lib/format";

export function PartnersView() {
  const session = useAdminSession();
  const params = useSearchParams();
  const filters = {
    status: params.get("status") ?? undefined,
    q: params.get("q") ?? undefined,
  };
  const result = useAdminQuery<Page<PartnerRow>>(
    `/admin/partners${query({ ...filters, page: params.get("page") ?? undefined })}`,
  );

  return (
    <section>
      <PageHeader
        title="Partners"
        description="Businesses that offer member benefits."
        actions={
          can(session, "partners.create") && (
            <Link
              href="/partners/new"
              className="rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-black hover:brightness-110"
            >
              Add partner
            </Link>
          )
        }
      />
      <ListFilters
        basePath="/partners"
        statuses={PARTNER_STATUSES}
        current={filters}
        searchPlaceholder="Search by name (3+ letters)"
      />
      <QueryBoundary query={result}>
        {(page) => (
          <>
            <DataTable
              rows={page.data}
              rowKey={(p) => p.id}
              empty="No partners match these filters."
              columns={[
                {
                  header: "Partner",
                  cell: (p) => (
                    <Link
                      href={`/partners/${p.id}`}
                      prefetch={false}
                      className="text-accent hover:underline"
                    >
                      {p.business_name}
                    </Link>
                  ),
                },
                { header: "Status", cell: (p) => <StatusBadge status={p.status} /> },
                { header: "Featured", cell: (p) => (p.is_featured ? "Yes" : "-") },
                { header: "Offers", align: "right", cell: (p) => p.offers_count ?? "-" },
                { header: "Updated", cell: (p) => formatDateTime(p.updated_at) },
              ]}
            />
            <Pagination meta={page.meta} basePath="/partners" params={filters} />
          </>
        )}
      </QueryBoundary>
    </section>
  );
}
