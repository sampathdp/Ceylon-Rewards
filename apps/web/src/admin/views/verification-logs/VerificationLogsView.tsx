"use client";

import { useSearchParams } from "next/navigation";
import { CursorPager } from "@/admin/components/ui/CursorPager";
import { DataTable } from "@/admin/components/ui/DataTable";
import { FilterForm } from "@/admin/components/ui/FilterForm";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { query } from "@/admin/lib/api/client";
import type { CursorPage } from "@/admin/lib/api/types";
import { formatDateTime } from "@/admin/lib/format";

type VerificationEntry = {
  id: string;
  result: string;
  channel: string;
  verified_at: string;
  card?: { id: string; last4: string } | null;
  partner?: { id: string; name: string } | null;
  location?: { id: string; name: string } | null;
};

const RESULTS = [
  "valid",
  "expired",
  "inactive_membership",
  "card_not_active",
  "not_found",
  "rate_limited",
  "malformed",
] as const;
const CHANNELS = ["qr", "nfc", "manual"] as const;

export function VerificationLogsView() {
  const search = useSearchParams();
  const get = (key: string) => search.get(key) ?? undefined;
  const filters = {
    result: get("result"),
    channel: get("channel"),
    partner: get("partner"),
    from: get("from"),
    to: get("to"),
  };
  const cursor = get("cursor");
  const result = useAdminQuery<CursorPage<VerificationEntry>>(
    `/admin/verification-logs${query({ ...filters, cursor })}`,
  );

  return (
    <section>
      <PageHeader
        title="Verification logs"
        description="Every card scan, newest first. Only the last four digits of a card number are shown."
      />
      <FilterForm
        basePath="/verification-logs"
        values={filters}
        inputs={[
          { name: "result", label: "Result", type: "select", options: RESULTS },
          { name: "channel", label: "Channel", type: "select", options: CHANNELS },
          { name: "partner", label: "Partner ID", placeholder: "26-character ID" },
          { name: "from", label: "From", type: "date" },
          { name: "to", label: "To", type: "date" },
        ]}
      />
      <QueryBoundary query={result}>
        {(result) => (
          <DataTable
            rows={result.data}
            rowKey={(e) => e.id}
            empty="No verification attempts match these filters."
            footer={
              <CursorPager
                meta={result.meta}
                basePath="/verification-logs"
                params={filters}
                cursor={cursor}
              />
            }
            columns={[
              {
                header: "When",
                cell: (e) => <span className="num text-xs">{formatDateTime(e.verified_at)}</span>,
              },
              { header: "Result", cell: (e) => <StatusBadge status={e.result} /> },
              {
                header: "Channel",
                cell: (e) => (
                  <span className="rounded-md bg-[var(--bg-3)] px-1.5 py-0.5 text-[11px] font-semibold uppercase text-[var(--tx-1)]">
                    {e.channel}
                  </span>
                ),
              },
              {
                header: "Card",
                cell: (e) =>
                  e.card ? (
                    <span className="num text-[var(--tx-0)]">•••• {e.card.last4}</span>
                  ) : (
                    "-"
                  ),
              },
              { header: "Partner", cell: (e) => e.partner?.name ?? "-" },
              { header: "Location", cell: (e) => e.location?.name ?? "-" },
            ]}
          />
        )}
      </QueryBoundary>
    </section>
  );
}
