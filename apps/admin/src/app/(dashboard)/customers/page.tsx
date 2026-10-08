import type { Metadata } from "next";
import Link from "next/link";
import { DataTable } from "@/components/ui/DataTable";
import { ListFilters } from "@/components/ui/ListFilters";
import { PageHeader } from "@/components/ui/PageHeader";
import { Pagination } from "@/components/ui/Pagination";
import { StatusBadge } from "@/components/ui/StatusBadge";
import type { CustomerRow } from "@/features/memberships/types";
import { adminApi, query } from "@/lib/api/server";
import type { Page } from "@/lib/api/types";
import { requirePermission } from "@/lib/auth/session";
import { formatDateTime } from "@/lib/format";

export const metadata: Metadata = { title: "Customers" };

type Params = { page?: string; status?: string; q?: string };

export default async function CustomersPage({ searchParams }: { searchParams: Promise<Params> }) {
  await requirePermission("customers.view");
  const params = await searchParams;
  const filters = { status: params.status, q: params.q };
  const result = await adminApi.get<Page<CustomerRow>>(
    `/admin/customers${query({ ...filters, page: params.page })}`,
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
      <DataTable
        rows={result.data}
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
      <Pagination meta={result.meta} basePath="/customers" params={filters} />
    </section>
  );
}
