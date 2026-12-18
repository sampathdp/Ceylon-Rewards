"use client";

import { useSearchParams } from "next/navigation";
import Link from "@/admin/components/ui/Link";
import { Plus, Star } from "lucide-react";
import { LinkButton } from "@/admin/components/ui/Button";
import { DataTable, rowLink, subLine } from "@/admin/components/ui/DataTable";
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
    source: params.get("source") ?? undefined,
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
            <LinkButton href="/partners/new">
              <Plus className="size-4" aria-hidden />
              Add partner
            </LinkButton>
          )
        }
      />
      <ListFilters
        basePath="/partners"
        statuses={PARTNER_STATUSES}
        current={filters}
        keep={{ source: filters.source }}
        searchPlaceholder="Search by name (3+ letters)"
      />
      <p className="mb-3 text-[13px]">
        <Link
          href={filters.source === "self" ? "/partners" : "/partners?source=self&status=draft"}
          prefetch={false}
          className="font-semibold text-[var(--ac-bright)]"
        >
          {filters.source === "self" ? "Show all partners" : "Pending self-registered businesses"}
        </Link>
      </p>
      <QueryBoundary query={result}>
        {(page) => (
          <DataTable
            rows={page.data}
            rowKey={(p) => p.id}
            empty="No partners match these filters."
            footer={<Pagination meta={page.meta} basePath="/partners" params={filters} />}
            columns={[
              {
                header: "Partner",
                cell: (p) => (
                  <Link href={`/partners/${p.id}`} prefetch={false} className={rowLink}>
                    {p.business_name}
                    <span className={subLine}>
                      /{p.slug}
                      {p.source === "self" ? " · self-registered" : ""}
                    </span>
                  </Link>
                ),
              },
              { header: "Status", cell: (p) => <StatusBadge status={p.status} /> },
              {
                header: "Featured",
                cell: (p) =>
                  p.is_featured ? (
                    <Star
                      className="size-4 fill-[var(--ac)] text-[var(--ac)]"
                      aria-label="Featured"
                    />
                  ) : (
                    <span className="text-[var(--tx-3)]">—</span>
                  ),
              },
              { header: "Offers", align: "right", cell: (p) => p.offers_count ?? "-" },
              { header: "Updated", cell: (p) => formatDateTime(p.updated_at) },
            ]}
          />
        )}
      </QueryBoundary>
    </section>
  );
}
