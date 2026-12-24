"use client";

import { useEffect, useState } from "react";
import { usePathname } from "next/navigation";
import { FileText } from "lucide-react";
import { Panel } from "@/admin/components/ui/Card";
import { BackLink, DetailGroups, Timeline } from "@/admin/components/ui/Detail";
import { Alert, SelectField, TextareaField } from "@/admin/components/ui/Form";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { Button } from "@/admin/components/ui/Button";
import { adminApi } from "@/admin/lib/api/client";
import { can, useAdminSession } from "@/admin/lib/auth/session";

type Document = { id: string; kind: string; status: string; review_note: string | null };
type Application = {
  id: string;
  reference: string;
  status: string;
  reason: string | null;
  organization: { id: string; slug: string; name: string };
  customer: { name: string | null };
  answers: Record<string, string>;
  documents: Document[];
  history: { event: string; note: string | null; at: string }[];
  stock_cards?: { id: string; card_number: string }[];
};
type Plan = { id: string; name: string; is_active: boolean };

export function ApplicationView() {
  const session = useAdminSession();
  const id = usePathname().split("/").filter(Boolean).at(-1);
  const [application, setApplication] = useState<Application | null>(null);
  const [plans, setPlans] = useState<Plan[]>([]);
  const [planId, setPlanId] = useState("");
  const [cardId, setCardId] = useState("");
  const [note, setNote] = useState("");
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  async function refresh() {
    if (!id) return;
    const result = await adminApi.get<{ data: Application }>(`/admin/applications/${id}`);
    setApplication(result.data);
    if (can(session, "organizations.view") && can(session, "applications.review")) {
      const available = await adminApi.get<{ data: Plan[] }>(
        `/admin/organizations/${result.data.organization.id}/plans`,
      );
      setPlans(available.data.filter((p) => p.is_active));
    }
  }
  useEffect(() => {
    void Promise.resolve()
      .then(refresh)
      .catch((cause: unknown) => setError(String(cause)));
  }, [id]); // eslint-disable-line react-hooks/exhaustive-deps
  async function action(path: string, body: unknown) {
    setBusy(true);
    setError("");
    try {
      await adminApi.post(path, body);
      await refresh();
    } catch (cause) {
      setError(String(cause));
    } finally {
      setBusy(false);
    }
  }
  if (!application)
    return (
      <section>
        <BackLink href="/applications">All applications</BackLink>
        <PageHeader title="Application" />
        {error ? (
          <Alert>{error}</Alert>
        ) : (
          <div
            className="flex flex-col items-center gap-3 py-12 text-[13px] text-[var(--tx-2)]"
            aria-live="polite"
          >
            <span
              className="size-7 animate-spin rounded-full border-[3px] border-[var(--line)] border-t-[var(--ac)]"
              aria-hidden
            />
            Loading application…
          </div>
        )}
      </section>
    );
  const base = `/admin/applications/${application.id}`;
  const canVerify = can(session, "eligibility.verify");
  return (
    <section>
      <BackLink href="/applications">All applications</BackLink>
      <PageHeader
        title={application.reference}
        description={
          <span className="flex flex-wrap items-center gap-2">
            <StatusBadge status={application.status} />
            <span>
              {application.organization.name} · {application.customer.name ?? "Member"}
            </span>
          </span>
        }
      />
      {application.reason && (
        <Alert tone="warn" className="mb-4">
          Review note: {application.reason}
        </Alert>
      )}
      {error && <Alert className="mb-4">{error}</Alert>}

      <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_360px]">
        <div className="min-w-0 space-y-4">
          <Panel title="Submitted details">
            <DetailGroups
              groups={[
                {
                  title: "Answers",
                  items: Object.entries(application.answers).map(([key, value]) => [
                    key.replaceAll("_", " "),
                    value,
                  ]),
                },
              ]}
            />
          </Panel>

          <Panel title="Documents" sub={`${application.documents.length} uploaded`}>
            {application.documents.length === 0 ? (
              <p className="py-4 text-center text-[12.5px] text-[var(--tx-3)]">
                No documents uploaded.
              </p>
            ) : (
              <ul className="divide-y divide-[var(--line-soft)]">
                {application.documents.map((d) => (
                  <li
                    key={d.id}
                    className="flex flex-wrap items-center justify-between gap-3 py-2.5"
                  >
                    <span className="flex min-w-0 items-center gap-2.5">
                      <span className="grid size-8 shrink-0 place-items-center rounded-lg bg-[var(--bg-3)] text-[var(--tx-2)]">
                        <FileText className="size-4" aria-hidden />
                      </span>
                      <span className="min-w-0">
                        <a
                          href={`/api/v1${base}/documents/${d.id}`}
                          target="_blank"
                          rel="noreferrer"
                          className="block truncate text-[13px] font-semibold capitalize hover:text-[var(--ac-bright)]"
                        >
                          {d.kind.replaceAll("_", " ")}
                        </a>
                        {d.review_note && (
                          <span className="block text-xs text-[var(--tx-2)]">{d.review_note}</span>
                        )}
                      </span>
                      <StatusBadge status={d.status} />
                    </span>
                    {canVerify && d.status === "pending" && (
                      <span className="flex gap-1.5">
                        <Button
                          size="sm"
                          variant="ok"
                          disabled={busy}
                          onClick={() =>
                            action(`${base}/documents/${d.id}/review`, { status: "accepted" })
                          }
                        >
                          Accept
                        </Button>
                        <Button
                          size="sm"
                          variant="danger"
                          disabled={busy}
                          onClick={() =>
                            action(`${base}/documents/${d.id}/review`, {
                              status: "rejected",
                              note: note || "Please replace this document.",
                            })
                          }
                        >
                          Reject
                        </Button>
                      </span>
                    )}
                  </li>
                ))}
              </ul>
            )}
          </Panel>

          <Panel title="History">
            <Timeline
              empty="No events yet."
              items={application.history.map((h, i) => ({
                key: `${h.at}-${i}`,
                title: h.event.replaceAll("_", " "),
                meta: new Date(h.at).toLocaleString("en-LK"),
                note: h.note,
              }))}
            />
          </Panel>
        </div>

        <div className="space-y-4">
          {canVerify && (
            <Panel title="Eligibility checks" sub="Record what you have verified.">
              <div className="flex flex-wrap gap-2">
                <Button
                  disabled={busy}
                  onClick={() => action(`${base}/employee-verification`, { status: "verified" })}
                  variant="secondary"
                >
                  Verify employee
                </Button>
                <Button
                  disabled={busy}
                  onClick={() => action(`${base}/vehicle-verification`, { status: "verified" })}
                  variant="secondary"
                >
                  Verify vehicle
                </Button>
              </div>
            </Panel>
          )}
          {can(session, "applications.review") && (
            <Panel title="Central review" sub="A note is required to reject or ask for more.">
              <div className="space-y-4">
                <TextareaField
                  label="Review note"
                  value={note}
                  onChange={(e) => setNote(e.target.value)}
                  placeholder="Reason or information requested"
                  rows={4}
                />
                <SelectField
                  label="Membership plan"
                  value={planId}
                  onChange={(e) => setPlanId(e.target.value)}
                >
                  <option value="">Select plan for approval</option>
                  {plans.map((p) => (
                    <option key={p.id} value={p.id}>
                      {p.name}
                    </option>
                  ))}
                </SelectField>
                {can(session, "cards.assign") && (
                  <SelectField
                    label="Card / membership number"
                    value={cardId}
                    onChange={(e) => setCardId(e.target.value)}
                  >
                    <option value="">Auto: next number (1–10 held)</option>
                    {application.stock_cards?.map((c) => (
                      <option key={c.id} value={c.id}>
                        {c.card_number}
                      </option>
                    ))}
                  </SelectField>
                )}
                <div className="flex flex-col gap-2">
                  <Button
                    disabled={busy || !planId}
                    onClick={() =>
                      action(`${base}/review`, {
                        decision: "approved",
                        plan_id: planId,
                        card_id: cardId || null,
                      })
                    }
                  >
                    Approve
                  </Button>
                  <div className="grid grid-cols-2 gap-2">
                    <Button
                      disabled={busy || !note}
                      onClick={() =>
                        action(`${base}/review`, {
                          decision: "additional_information_required",
                          note,
                        })
                      }
                      variant="secondary"
                    >
                      Request info
                    </Button>
                    <Button
                      disabled={busy || !note}
                      onClick={() => action(`${base}/review`, { decision: "rejected", note })}
                      variant="danger"
                    >
                      Reject
                    </Button>
                  </div>
                </div>
              </div>
            </Panel>
          )}
        </div>
      </div>
    </section>
  );
}
