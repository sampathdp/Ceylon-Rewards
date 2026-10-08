import type { Metadata } from "next";
import { CursorPager } from "@/components/ui/CursorPager";
import { DataTable } from "@/components/ui/DataTable";
import { FilterForm } from "@/components/ui/FilterForm";
import { PageHeader } from "@/components/ui/PageHeader";
import { StatusBadge } from "@/components/ui/StatusBadge";
import { adminApi, query } from "@/lib/api/server";
import type { CursorPage } from "@/lib/api/types";
import { requirePermission } from "@/lib/auth/session";
import { formatDateTime } from "@/lib/format";

export const metadata: Metadata = { title: "Verification logs" };

type VerificationEntry = {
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

type Params = {
  cursor?: string;
  result?: string;
  channel?: string;
  partner?: string;
  from?: string;
  to?: string;
};

export default async function VerificationLogsPage({
  searchParams,
}: {
  searchParams: Promise<Params>;
}) {
  await requirePermission("verification-logs.view");
  const params = await searchParams;
  const filters = {
    result: params.result,
    channel: params.channel,
    partner: params.partner,
    from: params.from,
    to: params.to,
  };
  const result = await adminApi.get<CursorPage<VerificationEntry>>(
    `/admin/verification-logs${query({ ...filters, cursor: params.cursor })}`,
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
      <DataTable
        rows={result.data}
        rowKey={(e) => `${e.verified_at}-${e.card?.id}-${e.channel}-${e.result}`}
        empty="No verification attempts match these filters."
        columns={[
          { header: "When", cell: (e) => formatDateTime(e.verified_at) },
          { header: "Result", cell: (e) => <StatusBadge status={e.result} /> },
          { header: "Channel", cell: (e) => <span className="uppercase">{e.channel}</span> },
          {
            header: "Card",
            cell: (e) => (e.card ? <span className="font-mono">…{e.card.last4}</span> : "-"),
          },
          { header: "Partner", cell: (e) => e.partner?.name ?? "-" },
          { header: "Location", cell: (e) => e.location?.name ?? "-" },
        ]}
      />
      <CursorPager
        meta={result.meta}
        basePath="/verification-logs"
        params={filters}
        cursor={params.cursor}
      />
    </section>
  );
}
