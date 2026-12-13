"use client";

import { useEffect, useState } from "react";
import { DataTable, rowLink, subLine } from "@/admin/components/ui/DataTable";
import { Alert, SelectField } from "@/admin/components/ui/Form";
import Link from "@/admin/components/ui/Link";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { adminApi } from "@/admin/lib/api/client";
import { describe, websiteTone, type OrganizationRow } from "./shared";

type Row = OrganizationRow & {
  draft_pages_count: number;
  changed_pages_count: number;
  website_updated_at: string | null;
};

/** Every organization website at a glance: status, unpublished work and last change. */
export function OrganizationWebsitesView() {
  const [status, setStatus] = useState("");
  const [rows, setRows] = useState<Row[] | null>(null);
  const [error, setError] = useState("");
  useEffect(() => {
    let live = true;
    adminApi
      .get<{ data: Row[] }>(`/admin/organization-websites${status ? `?status=${status}` : ""}`)
      .then((r) => live && (setRows(r.data), setError("")))
      .catch((cause: unknown) => live && setError(describe(cause)));
    return () => {
      live = false;
    };
  }, [status]);

  return (
    <section>
      <PageHeader
        title="Organization websites"
        description="Publishing status of every organization website."
      />
      <div className="mb-4 max-w-xs">
        <SelectField label="Status" value={status} onChange={(e) => setStatus(e.target.value)}>
          <option value="">All</option>
          <option value="draft">Draft</option>
          <option value="published">Published</option>
          <option value="suspended">Suspended</option>
          <option value="archived">Archived</option>
        </SelectField>
      </div>
      {error && <Alert className="mb-4">{error}</Alert>}
      <DataTable
        rows={rows ?? []}
        rowKey={(r) => r.id}
        empty={rows ? "No websites." : "Loading…"}
        columns={[
          {
            header: "Website",
            cell: (r) => (
              <Link href={`/organizations/${r.id}`} className={rowLink}>
                {r.website?.display_name || r.name}
                <span className={subLine}>/{r.slug}</span>
              </Link>
            ),
          },
          {
            header: "Status",
            cell: (r) => (
              <StatusBadge
                status={r.website?.status ?? "none"}
                tone={websiteTone(r.website?.status)}
              />
            ),
          },
          { header: "Organization", cell: (r) => <StatusBadge status={r.status} /> },
          {
            header: "Pages",
            align: "right",
            cell: (r) => `${r.published_pages_count ?? 0}/${r.pages_count ?? 0}`,
          },
          { header: "Unpublished changes", align: "right", cell: (r) => r.changed_pages_count },
          {
            header: "Last published",
            cell: (r) =>
              r.website?.published_at
                ? new Date(r.website.published_at).toLocaleString("en-LK")
                : "Never",
          },
          {
            header: "",
            align: "right",
            cell: (r) =>
              r.website?.status === "published" && r.status === "active" ? (
                <a
                  href={`/${r.slug}`}
                  target="_blank"
                  rel="noreferrer"
                  className="text-[13px] font-semibold text-[var(--ac-bright)] hover:underline"
                >
                  Open
                </a>
              ) : null,
          },
        ]}
      />
    </section>
  );
}
