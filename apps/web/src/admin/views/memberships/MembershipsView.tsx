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
import { MEMBERSHIP_STATUSES, type MembershipRow } from "@/admin/features/memberships/types";
import { query } from "@/admin/lib/api/client";
import type { Page } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { formatDateTime } from "@/admin/lib/format";

export function MembershipsView() {
  const session = useAdminSession();
  const params = useSearchParams();
  const filters = {
    status: params.get("status") ?? undefined,
    q: params.get("q") ?? undefined,
    expires_before: params.get("expires_before") ?? undefined,
  };
  const result = useAdminQuery<Page<MembershipRow>>(
    `/admin/memberships${query({ ...filters, sort: "expires_at", page: params.get("page") ?? undefined })}`,
  );

  return (
    <section>
      <PageHeader
        title="Memberships"
        description="Sorted by expiry date, soonest first."
        actions={
          can(session, "memberships.create") && (
            <LinkButton href="/memberships/new">
              <Plus className="size-4" aria-hidden />
              Create membership
            </LinkButton>
          )
        }
      />
      <ListFilters
        basePath="/memberships"
        statuses={MEMBERSHIP_STATUSES}
        current={filters}
        searchPlaceholder="Membership number or email starts with"
      />
      <QueryBoundary query={result}>
        {(page) => (
            <DataTable
              rows={page.data}
              rowKey={(m) => m.id}
              empty="No memberships match these filters."
              footer={<Pagination meta={page.meta} basePath="/memberships" params={filters} />}
              columns={[
                {
                  header: "Membership",
                  cell: (m) => (
                    <Link
                      href={`/memberships/${m.id}`}
                      prefetch={false}
                      className={`num ${rowLink}`}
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
                        <span className="font-medium text-[var(--tx-0)]">{m.customer.name ?? m.customer.email}</span>
                        <span className={subLine}>{m.customer.email}</span>
                      </span>
                    ) : (
                      "-"
                    ),
                },
                { header: "Plan", cell: (m) => m.plan?.name ?? "-" },
                {
                  header: "Card",
                  cell: (m) =>
                    m.card_number ? (
                      <span className="num">{m.card_number}</span>
                    ) : (
                      <span className="text-[var(--tx-3)]">None</span>
                    ),
                },
                { header: "Status", cell: (m) => <StatusBadge status={m.status} /> },
                { header: "Starts", cell: (m) => formatDateTime(m.starts_at) },
                { header: "Expires", cell: (m) => formatDateTime(m.expires_at) },
              ]}
            />
        )}
      </QueryBoundary>
    </section>
  );
}
