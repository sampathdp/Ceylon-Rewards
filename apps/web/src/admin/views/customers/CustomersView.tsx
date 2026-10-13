"use client";

import { useSearchParams } from "next/navigation";
import Link from "@/admin/components/ui/Link";
import { DataTable } from "@/admin/components/ui/DataTable";
import { ListFilters } from "@/admin/components/ui/ListFilters";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { Pagination } from "@/admin/components/ui/Pagination";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import type { CustomerRow } from "@/admin/features/memberships/types";
import { query } from "@/admin/lib/api/client";
import type { Page } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { formatDateTime } from "@/admin/lib/format";

export function CustomersView() {
  const params = useSearchParams();
  const filters = {
    status: params.get("status") ?? undefined,
    q: params.get("q") ?? undefined,
  };
  const result = useAdminQuery<Page<CustomerRow>>(
    `/admin/customers${query({ ...filters, page: params.get("page") ?? undefined })}`,
  );

  return (
    <section>
      <PageHeader title="Customers" description="People who registered on the public site." />
      <ListFilters
        basePath="/customers"
        statuses={["active", "suspended"]}
        current={filters}
        searchPlaceholder="Email starts with"
      />
      <QueryBoundary query={result}>
        {(page) => (
          <>
            <DataTable
              rows={page.data}
              rowKey={(c) => c.id}
              empty="No customers match these filters."
              columns={[
                {
                  header: "Customer",
                  cell: (c) => (
                    <Link
                      href={`/customers/${c.id}`}
                      prefetch={false}
                      className="text-accent hover:underline"
                    >
                      {[c.first_name, c.last_name].filter(Boolean).join(" ") || c.email}
                    </Link>
                  ),
                },
                { header: "Email", cell: (c) => c.email },
                { header: "Phone", cell: (c) => c.phone ?? "-" },
                { header: "Status", cell: (c) => <StatusBadge status={c.status} /> },
                { header: "Last sign-in", cell: (c) => formatDateTime(c.last_login_at) },
                { header: "Joined", cell: (c) => formatDateTime(c.created_at) },
              ]}
            />
            <Pagination meta={page.meta} basePath="/customers" params={filters} />
          </>
        )}
      </QueryBoundary>
    </section>
  );
}
