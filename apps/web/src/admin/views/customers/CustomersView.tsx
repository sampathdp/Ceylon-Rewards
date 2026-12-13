"use client";

import { useSearchParams } from "next/navigation";
import Link from "@/admin/components/ui/Link";
import { Plus } from "lucide-react";
import { LinkButton } from "@/admin/components/ui/Button";
import { DataTable, rowLink, subLine } from "@/admin/components/ui/DataTable";
import { ListFilters } from "@/admin/components/ui/ListFilters";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { Pagination } from "@/admin/components/ui/Pagination";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import type { CustomerRow } from "@/admin/features/memberships/types";
import { query } from "@/admin/lib/api/client";
import type { Page } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { formatDateTime } from "@/admin/lib/format";

export function CustomersView() {
  const session = useAdminSession();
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
      <PageHeader
        title="Customers"
        description="People who registered on the public site, or were added by staff."
        actions={
          can(session, "customers.create") && (
            <LinkButton href="/customers/new">
              <Plus className="size-4" aria-hidden />
              Add customer
            </LinkButton>
          )
        }
      />
      <ListFilters
        basePath="/customers"
        statuses={["active", "suspended"]}
        current={filters}
        searchPlaceholder="Email starts with"
      />
      <QueryBoundary query={result}>
        {(page) => (
            <DataTable
              rows={page.data}
              rowKey={(c) => c.id}
              empty="No customers match these filters."
              footer={<Pagination meta={page.meta} basePath="/customers" params={filters} />}
              columns={[
                {
                  header: "Customer",
                  cell: (c) => (
                    <Link href={`/customers/${c.id}`} prefetch={false} className={rowLink}>
                      {[c.first_name, c.last_name].filter(Boolean).join(" ") || c.email}
                      <span className={subLine}>{c.email}</span>
                    </Link>
                  ),
                },
                { header: "Phone", cell: (c) => <span className="num">{c.phone ?? "—"}</span> },
                { header: "Status", cell: (c) => <StatusBadge status={c.status} /> },
                { header: "Last sign-in", cell: (c) => formatDateTime(c.last_login_at) },
                { header: "Joined", cell: (c) => formatDateTime(c.created_at) },
              ]}
            />
        )}
      </QueryBoundary>
    </section>
  );
}
