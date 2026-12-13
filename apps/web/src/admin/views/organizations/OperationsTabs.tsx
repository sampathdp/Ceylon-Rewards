"use client";

import { useEffect, useState, type FormEvent } from "react";
import { Download, FileUp, Plus, Trash2 } from "lucide-react";
import { Button, buttonClass } from "@/admin/components/ui/Button";
import { CATEGORICAL, Card, Panel } from "@/admin/components/ui/Card";
import { StackBar } from "@/admin/components/ui/charts";
import { DataTable, subLine } from "@/admin/components/ui/DataTable";
import { Field } from "@/admin/components/ui/Field";
import { Alert, CheckField, Full, SelectField, TextareaField } from "@/admin/components/ui/Form";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { adminApi } from "@/admin/lib/api/client";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { Section, Spinner, describe, orgPath, useAction, useResource } from "./shared";

type EligibilityField = {
  key: string;
  label: string;
  type: "text" | "date" | "number" | "document";
  required: boolean;
};

type Settings = {
  registration_enabled: boolean;
  number_prefix: string;
  number_padding: number;
  number_format_locked: boolean;
  validity_months: number;
  approval_sla_working_hours: number;
  eligibility_fields: EligibilityField[];
  landing_content: { heading?: string | null; body?: string | null } | null;
  benefits: { title: string; text?: string | null }[];
  terms: string | null;
};

type Plan = {
  id: string;
  code: string;
  name: string;
  description: string | null;
  duration_months: number;
  price_minor: number;
  currency: string;
  is_active: boolean;
  sort_order: number;
};

export function MembershipTab({ id, isPlatform }: { id: string; isPlatform: boolean }) {
  const session = useAdminSession();
  const manage = can(session, "organizations.manage");
  const settings = useResource<Settings>(orgPath(id, "/membership-settings"));
  const plans = useResource<Plan[]>(orgPath(id, "/plans"));
  const action = useAction();
  const [draft, setDraft] = useState<Settings | null>(null);
  const current = draft ?? settings.data;

  if (settings.error) return <Alert>{settings.error}</Alert>;
  if (!current) return <Spinner />;
  const set = (patch: Partial<Settings>) => setDraft({ ...current, ...patch });

  async function save(event: FormEvent) {
    event.preventDefault();
    if (!current) return;
    const saved = await action.run(
      () =>
        adminApi.put<{ data: Settings }>(orgPath(id, "/membership-settings"), {
          ...current,
          landing_content:
            current.landing_content?.heading || current.landing_content?.body
              ? current.landing_content
              : null,
        }),
      "Membership settings saved.",
    );
    if (saved) {
      settings.setData(saved.data);
      setDraft(null);
    }
  }

  const fields = current.eligibility_fields;
  const setField = (i: number, patch: Partial<EligibilityField>) =>
    set({ eligibility_fields: fields.map((f, j) => (j === i ? { ...f, ...patch } : f)) });

  return (
    <div className="space-y-4">
      {action.error && <Alert>{action.error}</Alert>}
      {action.success && <Alert tone="ok">{action.success}</Alert>}
      <Card>
        <form onSubmit={save}>
          <fieldset disabled={!manage || action.busy}>
            <Section
              title="Registration"
              sub={isPlatform ? "The main Ceylon Rewards registration must stay open." : undefined}
            >
              <Full>
                <CheckField
                  label="Registration open"
                  description="Customers can apply to this organization from its website."
                  checked={current.registration_enabled}
                  onChange={(e) => set({ registration_enabled: e.target.checked })}
                />
              </Full>
              <Field
                label="Membership number prefix"
                value={current.number_prefix}
                disabled={current.number_format_locked}
                hint={
                  current.number_format_locked
                    ? "Locked: numbers have already been issued."
                    : "e.g. CR/HNB/"
                }
                onChange={(e) => set({ number_prefix: e.target.value.toUpperCase() })}
              />
              <Field
                label="Number padding"
                type="number"
                min={3}
                max={8}
                disabled={current.number_format_locked}
                value={current.number_padding}
                hint={`First number: ${current.number_prefix}${"1".padStart(current.number_padding, "0")}`}
                onChange={(e) => set({ number_padding: Number(e.target.value) })}
              />
              <Field
                label="Validity (months)"
                type="number"
                min={1}
                max={120}
                value={current.validity_months}
                onChange={(e) => set({ validity_months: Number(e.target.value) })}
              />
              <Field
                label="Approval SLA (working hours)"
                type="number"
                min={1}
                max={720}
                value={current.approval_sla_working_hours}
                onChange={(e) => set({ approval_sla_working_hours: Number(e.target.value) })}
              />
            </Section>
            <Section
              title="Eligibility questions"
              sub="Asked on every application. Document questions take a private upload."
            >
              <Full>
                <ul className="space-y-2">
                  {fields.map((f, i) => (
                    <li
                      key={i}
                      className="grid items-end gap-2 sm:grid-cols-[1fr_1.4fr_auto_auto_auto]"
                    >
                      <Field
                        label="Key"
                        value={f.key}
                        pattern="[a-z][a-z0-9_]*"
                        onChange={(e) => setField(i, { key: e.target.value })}
                      />
                      <Field
                        label="Label"
                        value={f.label}
                        onChange={(e) => setField(i, { label: e.target.value })}
                      />
                      <SelectField
                        label="Type"
                        value={f.type}
                        onChange={(e) =>
                          setField(i, { type: e.target.value as EligibilityField["type"] })
                        }
                      >
                        <option value="text">Text</option>
                        <option value="number">Number</option>
                        <option value="date">Date</option>
                        <option value="document">Document</option>
                      </SelectField>
                      <CheckField
                        label="Required"
                        checked={f.required}
                        onChange={(e) => setField(i, { required: e.target.checked })}
                      />
                      <Button
                        type="button"
                        variant="ghost"
                        aria-label={`Remove ${f.label || "question"}`}
                        onClick={() =>
                          set({ eligibility_fields: fields.filter((_, j) => j !== i) })
                        }
                      >
                        <Trash2 className="size-4" aria-hidden />
                      </Button>
                    </li>
                  ))}
                </ul>
                <Button
                  type="button"
                  variant="secondary"
                  size="sm"
                  className="mt-2"
                  onClick={() =>
                    set({
                      eligibility_fields: [
                        ...fields,
                        { key: "", label: "", type: "text", required: true },
                      ],
                    })
                  }
                >
                  <Plus className="size-3.5" aria-hidden /> Add question
                </Button>
              </Full>
            </Section>
            <Section title="Membership page content">
              <Field
                label="Heading"
                maxLength={150}
                value={current.landing_content?.heading ?? ""}
                onChange={(e) =>
                  set({ landing_content: { ...current.landing_content, heading: e.target.value } })
                }
              />
              <Full>
                <TextareaField
                  label="Introduction"
                  rows={3}
                  maxLength={2000}
                  value={current.landing_content?.body ?? ""}
                  onChange={(e) =>
                    set({ landing_content: { ...current.landing_content, body: e.target.value } })
                  }
                />
              </Full>
              <Full>
                <TextareaField
                  label="Terms"
                  rows={4}
                  maxLength={20000}
                  value={current.terms ?? ""}
                  onChange={(e) => set({ terms: e.target.value || null })}
                />
              </Full>
            </Section>
          </fieldset>
          {manage && (
            <div className="flex justify-end">
              <Button type="submit" loading={action.busy}>
                Save membership settings
              </Button>
            </div>
          )}
        </form>
      </Card>
      <PlansPanel
        id={id}
        plans={plans.data}
        error={plans.error}
        reload={plans.reload}
        manage={manage}
      />
    </div>
  );
}

function PlansPanel({
  id,
  plans,
  error,
  reload,
  manage,
}: {
  id: string;
  plans: Plan[] | null;
  error: string;
  reload: () => void;
  manage: boolean;
}) {
  const action = useAction();
  const [form, setForm] = useState({
    code: "",
    name: "",
    price: "",
    currency: "LKR",
    months: "12",
  });
  async function create(event: FormEvent) {
    event.preventDefault();
    const ok = await action.run(
      () =>
        adminApi.post(`/admin/organizations/${id}/plans`, {
          code: form.code,
          name: form.name,
          price_minor: Math.round(Number(form.price) * 100),
          currency: form.currency,
          duration_months: Number(form.months),
        }),
      "Plan created.",
    );
    if (ok !== null) {
      setForm({ ...form, code: "", name: "", price: "" });
      reload();
    }
  }
  async function toggle(plan: Plan) {
    const ok = await action.run(
      () =>
        adminApi.put(`/admin/organizations/${id}/plans/${plan.id}`, {
          name: plan.name,
          description: plan.description,
          price_minor: plan.price_minor,
          currency: plan.currency,
          duration_months: plan.duration_months,
          is_active: !plan.is_active,
          sort_order: plan.sort_order,
        }),
      plan.is_active ? "Plan deactivated." : "Plan activated.",
    );
    if (ok !== null) reload();
  }
  return (
    <Panel title="Membership plans" sub="Plans of this organization only">
      {error && <Alert>{error}</Alert>}
      {action.error && <Alert className="mb-3">{action.error}</Alert>}
      {action.success && (
        <Alert tone="ok" className="mb-3">
          {action.success}
        </Alert>
      )}
      <DataTable
        rows={plans ?? []}
        rowKey={(p) => p.id}
        empty={plans ? "No plans yet." : "Loading…"}
        columns={[
          {
            header: "Plan",
            cell: (p) => (
              <span className="font-semibold text-[var(--tx-0)]">
                {p.name}
                <span className={subLine}>{p.code}</span>
              </span>
            ),
          },
          { header: "Price", cell: (p) => `${p.currency} ${(p.price_minor / 100).toFixed(2)}` },
          { header: "Duration", cell: (p) => `${p.duration_months} months` },
          {
            header: "Status",
            cell: (p) => <StatusBadge status={p.is_active ? "active" : "inactive"} />,
          },
          {
            header: "",
            align: "right",
            cell: (p) =>
              manage && (
                <Button size="sm" variant="ghost" onClick={() => toggle(p)} disabled={action.busy}>
                  {p.is_active ? "Deactivate" : "Activate"}
                </Button>
              ),
          },
        ]}
      />
      {manage && (
        <form onSubmit={create} className="mt-4 grid items-end gap-3 sm:grid-cols-6">
          <Field
            label="Code"
            required
            pattern="[A-Z0-9_-]+"
            value={form.code}
            onChange={(e) => setForm({ ...form, code: e.target.value.toUpperCase() })}
          />
          <div className="sm:col-span-2">
            <Field
              label="Name"
              required
              maxLength={100}
              value={form.name}
              onChange={(e) => setForm({ ...form, name: e.target.value })}
            />
          </div>
          <Field
            label="Price"
            type="number"
            required
            min={0}
            step="0.01"
            value={form.price}
            onChange={(e) => setForm({ ...form, price: e.target.value })}
          />
          <Field
            label="Currency"
            required
            pattern="[A-Z]{3}"
            maxLength={3}
            value={form.currency}
            onChange={(e) => setForm({ ...form, currency: e.target.value.toUpperCase() })}
          />
          <Field
            label="Months"
            type="number"
            required
            min={1}
            max={120}
            value={form.months}
            onChange={(e) => setForm({ ...form, months: e.target.value })}
          />
          <div className="sm:col-span-6 flex justify-end">
            <Button type="submit" loading={action.busy}>
              <Plus className="size-4" aria-hidden /> Add plan
            </Button>
          </div>
        </form>
      )}
    </Panel>
  );
}

type Assignments = {
  partners: { id: string; name: string; status: string }[];
  offers: { id: string; title: string; partner_id: string; partner_name: string }[];
  admins: { user_id: string; email: string; name: string | null; role: string }[];
};

const ROLES = [
  ["corporate_admin", "Organization administrator"],
  ["hr", "HR administrator"],
  ["content_manager", "Content manager"],
] as const;

export function AccessTab({ id }: { id: string }) {
  const session = useAdminSession();
  const manage = can(session, "organizations.manage");
  const resource = useResource<Assignments>(`/admin/organizations/${id}/assignments`);
  const action = useAction();
  const [editedPartners, setPartners] = useState<string | null>(null);
  const [editedOffers, setOffers] = useState<string | null>(null);
  const [editedAdmins, setAdmins] = useState<
    { user_id: string; role: string; label: string }[] | null
  >(null);
  const [newAdmin, setNewAdmin] = useState({ user_id: "", role: "corporate_admin" });

  if (resource.error) return <Alert>{resource.error}</Alert>;
  if (!resource.data) return <Spinner />;
  const data = resource.data;
  const partners = editedPartners ?? data.partners.map((p) => p.id).join("\n");
  const offers = editedOffers ?? data.offers.map((o) => o.id).join("\n");
  const admins =
    editedAdmins ??
    data.admins.map((a) => ({
      user_id: a.user_id,
      role: a.role,
      label: a.name ? `${a.name} · ${a.email}` : a.email,
    }));
  const lines = (value: string) =>
    value
      .split(/[\s,]+/)
      .map((v) => v.trim())
      .filter(Boolean);

  async function save(event: FormEvent) {
    event.preventDefault();
    const saved = await action.run(
      () =>
        adminApi.put<{ data: Assignments }>(`/admin/organizations/${id}/assignments`, {
          partner_ids: lines(partners),
          offer_ids: lines(offers),
          admins: admins.map(({ user_id, role }) => ({ user_id, role })),
        }),
      "Assignments saved.",
    );
    if (saved) {
      resource.setData(saved.data);
      setPartners(null);
      setOffers(null);
      setAdmins(null);
    }
  }

  return (
    <form onSubmit={save} className="space-y-4">
      {action.error && <Alert>{action.error}</Alert>}
      {action.success && <Alert tone="ok">{action.success}</Alert>}
      <Card>
        <fieldset disabled={!manage || action.busy}>
          <Section
            title="Administrators"
            sub="Assigned administrators act only on this organization. Their role must also grant the matching permissions."
          >
            <Full>
              <ul className="divide-y divide-[var(--line-soft)] text-[13px]">
                {admins.length === 0 && (
                  <li className="py-2 text-[var(--tx-2)]">No administrators assigned.</li>
                )}
                {admins.map((a, i) => (
                  <li
                    key={`${a.user_id}-${i}`}
                    className="flex items-center justify-between gap-3 py-2"
                  >
                    <span>
                      {a.label}
                      <span className={subLine}>
                        {ROLES.find(([r]) => r === a.role)?.[1] ?? a.role}
                      </span>
                    </span>
                    <Button
                      type="button"
                      size="sm"
                      variant="ghost"
                      onClick={() => setAdmins(admins.filter((_, j) => j !== i))}
                    >
                      Remove
                    </Button>
                  </li>
                ))}
              </ul>
            </Full>
            <Field
              label="Administrator user ID"
              value={newAdmin.user_id}
              maxLength={26}
              hint="The 26-character ID from Users."
              onChange={(e) =>
                setNewAdmin({ ...newAdmin, user_id: e.target.value.trim().toUpperCase() })
              }
            />
            <div className="flex items-end gap-2">
              <SelectField
                label="Role"
                value={newAdmin.role}
                onChange={(e) => setNewAdmin({ ...newAdmin, role: e.target.value })}
              >
                {ROLES.map(([value, label]) => (
                  <option key={value} value={value}>
                    {label}
                  </option>
                ))}
              </SelectField>
              <Button
                type="button"
                variant="secondary"
                disabled={newAdmin.user_id.length !== 26}
                onClick={() => {
                  setAdmins([...admins, { ...newAdmin, label: newAdmin.user_id }]);
                  setNewAdmin({ ...newAdmin, user_id: "" });
                }}
              >
                Add
              </Button>
            </div>
          </Section>
          <Section
            title="Partners and offers"
            sub="One public ID per line. Every offer must belong to an assigned partner. The website shows only these."
          >
            <TextareaField
              label={`Partner IDs (${lines(partners).length})`}
              rows={6}
              value={partners}
              onChange={(e) => setPartners(e.target.value)}
              className="num text-[12.5px]"
            />
            <TextareaField
              label={`Offer IDs (${lines(offers).length})`}
              rows={6}
              value={offers}
              onChange={(e) => setOffers(e.target.value)}
              className="num text-[12.5px]"
            />
            <Full>
              <p className="text-[12px] text-[var(--tx-2)]">
                Currently: {resource.data.partners.map((p) => p.name).join(", ") || "no partners"}.
              </p>
            </Full>
          </Section>
        </fieldset>
        {manage && (
          <div className="flex justify-end">
            <Button type="submit" loading={action.busy}>
              Save assignments
            </Button>
          </div>
        )}
      </Card>
    </form>
  );
}

type Import = {
  id: string;
  status: string;
  success_count: number;
  skipped_count: number;
  failed_count: number;
  created_at?: string;
  rows?: { row: number; status: string; error_code: string | null }[];
};

export function ImportsTab({ id }: { id: string }) {
  const history = useResource<Import[]>(`/admin/organizations/${id}/imports`);
  const action = useAction();
  const [preview, setPreview] = useState<Import | null>(null);

  async function upload(file: File) {
    const form = new FormData();
    form.append("file", file);
    const result = await action.run(() =>
      adminApi.post<{ data: Import }>(`/admin/organizations/${id}/imports`, form),
    );
    if (result) {
      setPreview(result.data);
      history.reload();
    }
  }
  async function commit() {
    if (!preview) return;
    const result = await action.run(
      () =>
        adminApi.post<{ data: Import }>(`/admin/organizations/${id}/imports/${preview.id}/commit`),
      "Import committed. Employees remain pending verification.",
    );
    if (result) {
      setPreview(result.data);
      history.reload();
    }
  }
  return (
    <div className="space-y-4">
      {action.error && <Alert>{action.error}</Alert>}
      {action.success && <Alert tone="ok">{action.success}</Alert>}
      <Card className="space-y-4">
        <Alert tone="info">
          Header: <code className="num">email,employee_number</code>. The preview validates up to
          1,000 rows; committing creates pending eligibility records only and never activates a
          membership.
        </Alert>
        <label className="flex cursor-pointer flex-col items-center gap-2 rounded-xl border border-dashed border-[var(--line)] bg-[var(--bg-3)] px-4 py-7 text-center text-[13px] text-[var(--tx-2)] hover:border-[var(--ac-line)]">
          <FileUp className="size-6 text-[var(--ac-bright)]" aria-hidden />
          <span className="font-semibold text-[var(--tx-0)]">Choose a CSV file</span>
          <input
            type="file"
            accept=".csv,text/csv"
            className="sr-only"
            disabled={action.busy}
            onChange={(e) => {
              const file = e.target.files?.[0];
              if (file) void upload(file);
              e.target.value = "";
            }}
          />
        </label>
        {preview && (
          <div className="space-y-3">
            <div className="flex flex-wrap items-center gap-2">
              <StatusBadge status={preview.status} tone="info" />
              <StatusBadge status={`${preview.success_count} imported`} tone="good" />
              <StatusBadge status={`${preview.skipped_count} skipped`} tone="warn" />
              <StatusBadge status={`${preview.failed_count} failed`} tone="bad" />
              {preview.status === "preview" && (
                <Button size="sm" loading={action.busy} onClick={commit} className="ml-auto">
                  Commit import
                </Button>
              )}
            </div>
            <ul className="max-h-48 divide-y divide-[var(--line-soft)] overflow-auto text-[12.5px]">
              {preview.rows?.map((r) => (
                <li key={r.row} className="flex items-center justify-between py-1.5">
                  <span className="num text-[var(--tx-2)]">Row {r.row}</span>
                  <span className="flex items-center gap-2">
                    {r.error_code && (
                      <code className="num text-xs text-[var(--bad)]">{r.error_code}</code>
                    )}
                    <StatusBadge status={r.status} />
                  </span>
                </li>
              ))}
            </ul>
          </div>
        )}
      </Card>
      <DataTable
        rows={history.data ?? []}
        rowKey={(i) => i.id}
        empty={history.error || (history.data ? "No imports yet." : "Loading…")}
        columns={[
          {
            header: "Import",
            cell: (i) => (
              <button
                type="button"
                className="num text-xs font-semibold hover:text-[var(--ac-bright)]"
                onClick={() =>
                  adminApi
                    .get<{ data: Import }>(`/admin/organizations/${id}/imports/${i.id}`)
                    .then((r) => setPreview(r.data))
                    .catch((cause: unknown) => action.setError(describe(cause)))
                }
              >
                {i.id}
              </button>
            ),
          },
          { header: "Status", cell: (i) => <StatusBadge status={i.status} /> },
          { header: "Imported", align: "right", cell: (i) => i.success_count },
          { header: "Skipped", align: "right", cell: (i) => i.skipped_count },
          { header: "Failed", align: "right", cell: (i) => i.failed_count },
        ]}
      />
    </div>
  );
}

type MembershipRow = {
  id: string;
  membership_number: string;
  status: string;
  expires_at: string;
  customer?: { id: string; name: string | null; email: string };
};

type Report = {
  memberships: Record<string, number>;
  applications: Record<string, number>;
  employees: Record<string, number>;
  status_changes: Record<string, number>;
  expiring_in_30_days: number;
  mean_review_working_hours: number | null;
  reviewed_within_sla: number;
  approval_sla_working_hours: number;
};

export function MembersTab({ id }: { id: string }) {
  const session = useAdminSession();
  const [status, setStatus] = useState("");
  const [page, setPage] = useState(1);
  const [rows, setRows] = useState<{
    data: MembershipRow[];
    meta: { current_page: number; last_page: number; total: number };
  } | null>(null);
  const [error, setError] = useState("");
  const report = useResource<Report>(
    can(session, "organization-reports.view") ? `/admin/organizations/${id}/report` : null,
  );

  useEffect(() => {
    let live = true;
    const params = new URLSearchParams({ page: String(page) });
    if (status) params.set("status", status);
    adminApi
      .get<{
        data: MembershipRow[];
        meta: { current_page: number; last_page: number; total: number };
      }>(`/admin/organizations/${id}/memberships?${params}`)
      .then((r) => live && (setRows(r), setError("")))
      .catch((cause: unknown) => live && setError(describe(cause)));
    return () => {
      live = false;
    };
  }, [id, status, page]);

  const parts = (record: Record<string, number>) =>
    Object.entries(record).map(([label, value], i) => ({
      label,
      value,
      color: CATEGORICAL[i % CATEGORICAL.length],
    }));

  return (
    <div className="space-y-4">
      {report.data && (
        <div
          className="grid gap-4"
          style={{ gridTemplateColumns: "repeat(auto-fit, minmax(260px, 1fr))" }}
        >
          <Panel title="Memberships" sub={`${report.data.expiring_in_30_days} expiring in 30 days`}>
            <StackBar parts={parts(report.data.memberships)} />
          </Panel>
          <Panel
            title="Applications"
            sub={`SLA ${report.data.approval_sla_working_hours} h · ${report.data.reviewed_within_sla} on time`}
            right={
              <a
                href={`/api/v1/admin/organizations/${id}/report.csv`}
                className={buttonClass("secondary", "sm")}
              >
                <Download className="size-3.5" aria-hidden /> CSV
              </a>
            }
          >
            <StackBar parts={parts(report.data.applications)} />
          </Panel>
          <Panel title="Employees" sub="Eligibility records">
            <StackBar parts={parts(report.data.employees)} />
          </Panel>
        </div>
      )}
      <Card pad="p-3" className="flex flex-wrap gap-1.5">
        {["", "pending", "active", "expired", "suspended", "cancelled"].map((value) => (
          <Button
            key={value || "all"}
            size="sm"
            variant={status === value ? "primary" : "ghost"}
            onClick={() => (setStatus(value), setPage(1))}
          >
            {value || "All"}
          </Button>
        ))}
      </Card>
      {error && <Alert>{error}</Alert>}
      <DataTable
        rows={rows?.data ?? []}
        rowKey={(m) => m.id}
        empty={rows ? "No memberships match." : "Loading…"}
        footer={
          rows &&
          rows.meta.last_page > 1 && (
            <div className="flex items-center justify-end gap-2 border-t border-[var(--line)] px-4 py-2.5 text-[12px]">
              <span className="mr-2 text-[var(--tx-2)]">
                page {rows.meta.current_page} of {rows.meta.last_page}
              </span>
              <Button
                size="sm"
                variant="secondary"
                disabled={page <= 1}
                onClick={() => setPage(page - 1)}
              >
                ← Prev
              </Button>
              <Button
                size="sm"
                variant="secondary"
                disabled={page >= rows.meta.last_page}
                onClick={() => setPage(page + 1)}
              >
                Next →
              </Button>
            </div>
          )
        }
        columns={[
          {
            header: "Number",
            cell: (m) => (
              <span className="num font-semibold text-[var(--tx-0)]">{m.membership_number}</span>
            ),
          },
          {
            header: "Member",
            cell: (m) => (
              <span>
                {m.customer?.name ?? "—"}
                <span className={subLine}>{m.customer?.email}</span>
              </span>
            ),
          },
          { header: "Status", cell: (m) => <StatusBadge status={m.status} /> },
          { header: "Expires", cell: (m) => new Date(m.expires_at).toLocaleDateString("en-LK") },
        ]}
      />
    </div>
  );
}

type Activity = {
  id: number;
  action: string;
  subject_type: string;
  subject_id: string | null;
  actor: string | null;
  at: string;
};

export function ActivityTab({ id }: { id: string }) {
  const [page, setPage] = useState(1);
  const [rows, setRows] = useState<{
    data: Activity[];
    meta: { current_page: number; last_page: number };
  } | null>(null);
  const [error, setError] = useState("");
  useEffect(() => {
    let live = true;
    adminApi
      .get<{ data: Activity[]; meta: { current_page: number; last_page: number } }>(
        `/admin/organizations/${id}/activity?page=${page}`,
      )
      .then((r) => live && setRows(r))
      .catch((cause: unknown) => live && setError(describe(cause)));
    return () => {
      live = false;
    };
  }, [id, page]);
  return (
    <div className="space-y-3">
      {error && <Alert>{error}</Alert>}
      <DataTable
        rows={rows?.data ?? []}
        rowKey={(a) => String(a.id)}
        empty={rows ? "No activity yet." : "Loading…"}
        columns={[
          { header: "When", cell: (a) => new Date(a.at).toLocaleString("en-LK") },
          { header: "Action", cell: (a) => <code className="num text-[12px]">{a.action}</code> },
          {
            header: "Subject",
            cell: (a) => (
              <span>
                {a.subject_type}
                <span className={subLine}>{a.subject_id}</span>
              </span>
            ),
          },
          { header: "By", cell: (a) => a.actor ?? "System" },
        ]}
      />
      {rows && rows.meta.last_page > 1 && (
        <div className="flex justify-end gap-2">
          <Button
            size="sm"
            variant="secondary"
            disabled={page <= 1}
            onClick={() => setPage(page - 1)}
          >
            ← Newer
          </Button>
          <Button
            size="sm"
            variant="secondary"
            disabled={page >= rows.meta.last_page}
            onClick={() => setPage(page + 1)}
          >
            Older →
          </Button>
        </div>
      )}
    </div>
  );
}
