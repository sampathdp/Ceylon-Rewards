import type { Metadata } from "next";
import { CursorPager } from "@/components/ui/CursorPager";
import { DataTable } from "@/components/ui/DataTable";
import { FilterForm } from "@/components/ui/FilterForm";
import { PageHeader } from "@/components/ui/PageHeader";
import { adminApi, query } from "@/lib/api/server";
import type { CursorPage } from "@/lib/api/types";
import { requirePermission } from "@/lib/auth/session";
import { formatDateTime } from "@/lib/format";

export const metadata: Metadata = { title: "Audit logs" };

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

type Params = {
  cursor?: string;
  action?: string;
  subject_type?: string;
  actor?: string;
  from?: string;
  to?: string;
};

function Values({ label, values }: { label: string; values: Record<string, unknown> | null }) {
  if (!values || Object.keys(values).length === 0) return null;
  return (
    <div className="min-w-0">
      <p className="text-xs text-muted">{label}</p>
      <pre className="mt-1 max-h-48 overflow-auto rounded-md bg-background p-2 text-xs">
        {JSON.stringify(values, null, 2)}
      </pre>
    </div>
  );
}

export default async function AuditLogsPage({ searchParams }: { searchParams: Promise<Params> }) {
  await requirePermission("audit-logs.view");
  const params = await searchParams;
  const filters = {
    action: params.action,
    subject_type: params.subject_type,
    actor: params.actor,
    from: params.from,
    to: params.to,
  };
  const result = await adminApi.get<CursorPage<AuditEntry>>(
    `/admin/audit-logs${query({ ...filters, cursor: params.cursor })}`,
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
      <DataTable
        rows={result.data}
        rowKey={(e) => `${e.created_at}-${e.request_id}-${e.action}-${e.subject_id}`}
        empty="No audit entries match these filters."
        columns={[
          { header: "When", cell: (e) => formatDateTime(e.created_at) },
          { header: "Action", cell: (e) => <code className="text-xs">{e.action}</code> },
          { header: "Actor", cell: (e) => e.actor?.email ?? "system" },
          {
            header: "Subject",
            cell: (e) => (
              <span>
                {e.subject_type ?? "-"}
                {e.subject_id && (
                  <span className="block font-mono text-xs text-muted">{e.subject_id}</span>
                )}
              </span>
            ),
          },
          {
            header: "Changes",
            cell: (e) =>
              e.old_values || e.new_values ? (
                <details>
                  <summary className="cursor-pointer text-accent">View</summary>
                  <div className="mt-2 grid gap-2">
                    <Values label="Before" values={e.old_values} />
                    <Values label="After" values={e.new_values} />
                    {e.request_id && <p className="text-xs text-muted">Request {e.request_id}</p>}
                  </div>
                </details>
              ) : (
                "-"
              ),
          },
        ]}
      />
      <CursorPager
        meta={result.meta}
        basePath="/audit-logs"
        params={filters}
        cursor={params.cursor}
      />
    </section>
  );
}
