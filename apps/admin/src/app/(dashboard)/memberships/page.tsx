import type { Metadata } from "next";
import Link from "next/link";
import { DataTable } from "@/components/ui/DataTable";
import { ListFilters } from "@/components/ui/ListFilters";
import { PageHeader } from "@/components/ui/PageHeader";
import { Pagination } from "@/components/ui/Pagination";
import { StatusBadge } from "@/components/ui/StatusBadge";
import { MEMBERSHIP_STATUSES, type MembershipRow } from "@/features/memberships/types";
import { adminApi, query } from "@/lib/api/server";
import type { Page } from "@/lib/api/types";
import { can, requirePermission } from "@/lib/auth/session";
import { formatDateTime } from "@/lib/format";

export const metadata: Metadata = { title: "Memberships" };

type Params = { page?: string; status?: string; q?: string; expires_before?: string };

export default async function MembershipsPage({ searchParams }: { searchParams: Promise<Params> }) {
  const session = await requirePermission("memberships.view");
  const params = await searchParams;
  const filters = { status: params.status, q: params.q, expires_before: params.expires_before };
  const result = await adminApi.get<Page<MembershipRow>>(
    `/admin/memberships${query({ ...filters, sort: "expires_at", page: params.page })}`,
  );

  return (
    <section>
      <PageHeader
        title="Memberships"
        description="Sorted by expiry date, soonest first."
        actions={
          can(session, "memberships.create") && (
            <Link
              href="/memberships/new"
              className="rounded-md bg-accent px-3.5 py-2 text-sm font-medium text-black hover:brightness-110"
            >
              Create membership
            </Link>
          )
        }
      />
      <ListFilters
        basePath="/memberships"
        statuses={MEMBERSHIP_STATUSES}
        current={filters}
        searchPlaceholder="Membership number or email starts with"
      />
      <DataTable
        rows={result.data}
        rowKey={(m) => m.id}
        empty="No memberships match these filters."
        columns={[
          {
            header: "Membership",
            cell: (m) => (
              <Link
                href={`/memberships/${m.id}`}
                prefetch={false}
                className="font-mono text-accent hover:underline"
              >
                {m.membership_number}
              </Link>
            ),
          },
          {
            header: "Customer",
            cell: (m) =>
              m.customer ? (
                <span>
                  {m.customer.name ?? m.customer.email}
                  <span className="block text-xs text-muted">{m.customer.email}</span>
                </span>
              ) : (
                "-"
              ),
          },
          { header: "Plan", cell: (m) => m.plan?.name ?? "-" },
          { header: "Status", cell: (m) => <StatusBadge status={m.status} /> },
          { header: "Starts", cell: (m) => formatDateTime(m.starts_at) },
          { header: "Expires", cell: (m) => formatDateTime(m.expires_at) },
        ]}
      />
      <Pagination meta={result.meta} basePath="/memberships" params={filters} />
    </section>
  );
}
