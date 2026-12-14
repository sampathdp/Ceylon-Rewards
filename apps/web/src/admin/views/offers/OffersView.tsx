"use client";

import { useSearchParams } from "next/navigation";
import Link from "@/admin/components/ui/Link";
import { Plus, X } from "lucide-react";
import { LinkButton } from "@/admin/components/ui/Button";
import { DataTable, rowLink, subLine } from "@/admin/components/ui/DataTable";
import { ListFilters } from "@/admin/components/ui/ListFilters";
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
              <LinkButton href="/offers" variant="secondary">
                <X className="size-4" aria-hidden />
                Clear partner filter
              </LinkButton>
            )}
            {can(session, "offers.create") && (
              <LinkButton href={`/offers/new${query({ partner })}`}>
                <Plus className="size-4" aria-hidden />
                Add offer
              </LinkButton>
            )}
          </>
        }
      />
      <ListFilters
        basePath="/offers"
        statuses={OFFER_STATUSES}
        current={{ status }}
        keep={{ partner }}
        search={false}
      />
      <QueryBoundary query={result}>
        {(page) => (
          <DataTable
            rows={page.data}
            rowKey={(o) => o.id}
            empty="No offers match these filters."
            footer={<Pagination meta={page.meta} basePath="/offers" params={filters} />}
            columns={[
              {
                header: "Offer",
                cell: (o) => (
                  <Link href={`/offers/${o.id}`} prefetch={false} className={rowLink}>
                    {o.title}
                    {o.summary && (
                      <span className={`${subLine} max-w-xs truncate`}>{o.summary}</span>
                    )}
                  </Link>
                ),
              },
              { header: "Partner", cell: (o) => o.partner?.business_name ?? "-" },
              { header: "Status", cell: (o) => <StatusBadge status={o.status} /> },
              { header: "Starts", cell: (o) => formatDateTime(o.starts_at) },
              { header: "Ends", cell: (o) => formatDateTime(o.ends_at) },
            ]}
          />
        )}
      </QueryBoundary>
    </section>
  );
}
