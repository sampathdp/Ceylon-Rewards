"use client";

import { useSearchParams } from "next/navigation";
import { CursorPager } from "@/admin/components/ui/CursorPager";
import { DataTable } from "@/admin/components/ui/DataTable";
import { FilterForm } from "@/admin/components/ui/FilterForm";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { query } from "@/admin/lib/api/client";
import type { CursorPage } from "@/admin/lib/api/types";
import { formatDateTime } from "@/admin/lib/format";

type AuditEntry = {
  action: string;
  subject_type: string | null;
  subject_id: string | null;
  actor: { id: string; email: string } | null;
  old_values: Record<string, unknown> | null;
  new_values: Record<string, unknown> | null;
  request_id: string | null;
  created_at: string;
};

function Values({ label, values }: { label: string; values: Record<string, unknown> | null }) {
  if (!values || Object.keys(values).length === 0) return null;
  return (
    <div className="min-w-0">
      <p className="eyebrow !text-[10px]">{label}</p>
      <pre className="num mt-1 max-h-48 overflow-auto rounded-lg border border-[var(--line-soft)] bg-[var(--bg-0)] p-2.5 text-[11.5px] leading-5 text-[var(--tx-1)]">
        {JSON.stringify(values, null, 2)}
      </pre>
    </div>
  );
}

export function AuditLogsView() {
  const search = useSearchParams();
  const get = (key: string) => search.get(key) ?? undefined;
  const filters = {
    action: get("action"),
    subject_type: get("subject_type"),
    actor: get("actor"),
    from: get("from"),
    to: get("to"),
  };
  const cursor = get("cursor");
  const result = useAdminQuery<CursorPage<AuditEntry>>(
    `/admin/audit-logs${query({ ...filters, cursor })}`,
  );

  return (
    <section>
      <PageHeader
        title="Audit logs"
        description="Who did what, newest first. Entries cannot be edited or deleted."
      />
      <FilterForm
        basePath="/audit-logs"
        values={filters}
        inputs={[
          { name: "action", label: "Action", placeholder: "card.batch_exported" },
          { name: "subject_type", label: "Subject type", placeholder: "membership_card" },
          { name: "actor", label: "Actor ID", placeholder: "26-character ID" },
          { name: "from", label: "From", type: "date" },
          { name: "to", label: "To", type: "date" },
        ]}
      />
      <QueryBoundary query={result}>
        {(result) => (
          <DataTable
            rows={result.data}
            rowKey={(e) => `${e.created_at}-${e.request_id}-${e.action}-${e.subject_id}`}
            empty="No audit entries match these filters."
            footer={
              <CursorPager
                meta={result.meta}
                basePath="/audit-logs"
                params={filters}
                cursor={cursor}
              />
            }
            columns={[
              {
                header: "When",
                cell: (e) => <span className="num text-xs">{formatDateTime(e.created_at)}</span>,
              },
              {
                header: "Action",
                cell: (e) => (
                  <code className="num rounded-md bg-[var(--bg-3)] px-1.5 py-0.5 text-[11.5px] text-[var(--tx-0)]">
                    {e.action}
                  </code>
                ),
              },
              {
                header: "Actor",
                cell: (e) => e.actor?.email ?? <span className="text-[var(--tx-3)]">system</span>,
              },
              {
                header: "Subject",
                cell: (e) => (
                  <span>
                    {e.subject_type ?? "-"}
                    {e.subject_id && (
                      <span className="num block text-xs text-[var(--tx-2)]">{e.subject_id}</span>
                    )}
                  </span>
                ),
              },
              {
                header: "Changes",
                cell: (e) =>
                  e.old_values || e.new_values ? (
                    <details>
                      <summary className="cursor-pointer select-none text-[12.5px] font-semibold text-[var(--ac-bright)]">
                        View changes
                      </summary>
                      <div className="mt-2 grid min-w-80 gap-2 whitespace-normal">
                        <Values label="Before" values={e.old_values} />
                        <Values label="After" values={e.new_values} />
                        {e.request_id && (
                          <p className="num text-[11px] text-[var(--tx-3)]">
                            Request {e.request_id}
                          </p>
                        )}
                      </div>
                    </details>
                  ) : (
                    "-"
                  ),
              },
            ]}
          />
        )}
      </QueryBoundary>
    </section>
  );
}
