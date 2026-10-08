import type { Metadata } from "next";
import Link from "next/link";
import { DataTable } from "@/components/ui/DataTable";
import { ListFilters } from "@/components/ui/ListFilters";
import { PageHeader } from "@/components/ui/PageHeader";
import { Pagination } from "@/components/ui/Pagination";
import { StatusBadge } from "@/components/ui/StatusBadge";
import { PARTNER_STATUSES, type PartnerRow } from "@/features/partners/types";
import { adminApi, query } from "@/lib/api/server";
import type { Page } from "@/lib/api/types";
import { can, requirePermission } from "@/lib/auth/session";
import { formatDateTime } from "@/lib/format";

export const metadata: Metadata = { title: "Partners" };

type Params = { page?: string; status?: string; q?: string };

export default async function PartnersPage({ searchParams }: { searchParams: Promise<Params> }) {
  const session = await requirePermission("partners.view");
  const params = await searchParams;
  const filters = { status: params.status, q: params.q };
  const result = await adminApi.get<Page<PartnerRow>>(
    `/admin/partners${query({ ...filters, page: params.page })}`,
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
      <DataTable
        rows={result.data}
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
      <Pagination meta={result.meta} basePath="/partners" params={filters} />
    </section>
  );
}
