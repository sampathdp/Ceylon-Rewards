"use client";

import { useEffect, useState } from "react";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { DataTable, rowLink } from "@/admin/components/ui/DataTable";
import { Alert } from "@/admin/components/ui/Form";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import Link from "@/admin/components/ui/Link";
import { adminApi } from "@/admin/lib/api/client";

type Application = {
  id: string;
  reference: string;
  status: string;
  organization: { id: string; slug: string; name: string };
  customer: string | null;
  submitted_at: string | null;
};

const STATUSES = [
  ["", "All"],
  ["submitted", "Submitted"],
  ["additional_information_required", "Information required"],
  ["approved", "Approved"],
  ["rejected", "Rejected"],
] as const;

const chip = (active: boolean) =>
  `inline-flex min-h-8 items-center rounded-lg border px-2.5 text-[12.5px] font-semibold transition-colors ${
    active
      ? "border-[var(--ac-line)] bg-[var(--ac-dim)] text-[var(--ac-bright)]"
      : "border-[var(--line-soft)] text-[var(--tx-1)] hover:bg-[var(--bg-2)] hover:text-[var(--tx-0)]"
  }`;

export function ApplicationsView() {
  const [applications, setApplications] = useState<Application[]>([]);
  const [status, setStatus] = useState("");
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(true);
  useEffect(() => {
    adminApi
      .get<{ data: Application[] }>(
        `/admin/applications${status ? `?status=${encodeURIComponent(status)}` : ""}`,
      )
      .then((result) => {
        setApplications(result.data);
        setError("");
      })
      .catch((cause: unknown) => setError(String(cause)))
      .finally(() => setLoading(false));
  }, [status]);

  return (
    <section>
      <PageHeader
        title="Membership applications"
        description="Review submissions for the organizations assigned to you."
      />
      <div className="adm-card mb-4 flex flex-wrap gap-1.5 rounded-2xl border border-[var(--line)] bg-[var(--bg-1)] p-3 shadow-[var(--sh-1)]">
        {STATUSES.map(([value, label]) => (
          <button
            key={value || "all"}
            type="button"
            aria-pressed={status === value}
            className={chip(status === value)}
            onClick={() => {
              if (value === status) return;
              setLoading(true);
              setStatus(value);
            }}
          >
            {label}
          </button>
        ))}
      </div>
      {error && <Alert className="mb-4">{error}</Alert>}
      {loading ? (
        <div
          className="flex flex-col items-center justify-center gap-3 py-12 text-[13px] text-[var(--tx-2)]"
          aria-live="polite"
        >
          <span
            className="size-7 animate-spin rounded-full border-[3px] border-[var(--line)] border-t-[var(--ac)]"
            aria-hidden
          />
          Loading applications…
        </div>
      ) : (
        <DataTable
          rows={applications}
          rowKey={(a) => a.id}
          empty="No applications match this status. Try another filter."
          columns={[
            {
              header: "Reference",
              cell: (a) => (
                <Link href={`/applications/${a.id}`} prefetch={false} className={`num ${rowLink}`}>
                  {a.reference}
                </Link>
              ),
            },
            { header: "Organization", cell: (a) => a.organization.name },
            {
              header: "Member",
              cell: (a) => <span className="text-[var(--tx-0)]">{a.customer ?? "Member"}</span>,
            },
            { header: "Status", cell: (a) => <StatusBadge status={a.status} /> },
            {
              header: "Submitted",
              cell: (a) =>
                a.submitted_at ? new Date(a.submitted_at).toLocaleDateString("en-LK") : "—",
            },
          ]}
        />
      )}
    </section>
  );
}
