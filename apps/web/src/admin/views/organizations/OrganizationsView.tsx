"use client";

import { useEffect, useState, type FormEvent } from "react";
import { useRouter } from "next/navigation";
import { Plus, Search } from "lucide-react";
import { Button } from "@/admin/components/ui/Button";
import { DataTable, rowLink, subLine } from "@/admin/components/ui/DataTable";
import { Field } from "@/admin/components/ui/Field";
import { Alert, CheckField, SelectField, TextareaField } from "@/admin/components/ui/Form";
import Link from "@/admin/components/ui/Link";
import { Modal, ModalFooter } from "@/admin/components/ui/Modal";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { adminApi } from "@/admin/lib/api/client";
import { adminHref } from "@/admin/lib/paths";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { isOrganizationSlug, SLUG_PATTERN } from "@/lib/org-site/reserved";
import { DEFAULT_COLORS } from "@/lib/org-site/theme";
import { describe, websiteTone, type OrganizationRow } from "./shared";

type Page = {
  data: OrganizationRow[];
  meta: { current_page: number; last_page: number; total: number };
};

const suggestSlug = (name: string) =>
  name
    .toLowerCase()
    .normalize("NFKD")
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-+|-+$/g, "")
    .slice(0, 60);

export function OrganizationsView() {
  const session = useAdminSession();
  const router = useRouter();
  const [q, setQ] = useState("");
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState("");
  const [websiteStatus, setWebsiteStatus] = useState("");
  const [page, setPage] = useState(1);
  const [result, setResult] = useState<Page | null>(null);
  const [error, setError] = useState("");
  const [open, setOpen] = useState(false);

  useEffect(() => {
    let live = true;
    const params = new URLSearchParams({ page: String(page) });
    if (search) params.set("q", search);
    if (status) params.set("status", status);
    if (websiteStatus) params.set("website_status", websiteStatus);
    adminApi
      .get<Page>(`/admin/organizations?${params}`)
      .then((r) => live && (setResult(r), setError("")))
      .catch((cause: unknown) => live && setError(describe(cause)));
    return () => {
      live = false;
    };
  }, [search, status, websiteStatus, page]);

  return (
    <section>
      <PageHeader
        title="Organizations"
        description="Every organization owns its membership programme, plans and website."
        actions={
          can(session, "organizations.create") && (
            <Button type="button" onClick={() => setOpen(true)}>
              <Plus className="size-4" aria-hidden /> New organization
            </Button>
          )
        }
      />
      <form
        className="adm-card mb-4 flex flex-wrap items-end gap-3 rounded-2xl border border-[var(--line)] bg-[var(--bg-1)] p-3"
        onSubmit={(e) => {
          e.preventDefault();
          setPage(1);
          setSearch(q.trim());
        }}
      >
        <div className="min-w-56 flex-1">
          <Field
            label="Search"
            placeholder="Name or address"
            value={q}
            onChange={(e) => setQ(e.target.value)}
          />
        </div>
        <SelectField
          label="Status"
          value={status}
          onChange={(e) => (setPage(1), setStatus(e.target.value))}
        >
          <option value="">All</option>
          <option value="active">Active</option>
          <option value="suspended">Suspended</option>
          <option value="inactive">Inactive</option>
        </SelectField>
        <SelectField
          label="Website"
          value={websiteStatus}
          onChange={(e) => (setPage(1), setWebsiteStatus(e.target.value))}
        >
          <option value="">All</option>
          <option value="draft">Draft</option>
          <option value="published">Published</option>
          <option value="suspended">Suspended</option>
          <option value="archived">Archived</option>
        </SelectField>
        <Button type="submit" variant="secondary">
          <Search className="size-4" aria-hidden /> Search
        </Button>
      </form>
      {error && <Alert className="mb-4">{error}</Alert>}
      <DataTable
        rows={result?.data ?? []}
        rowKey={(o) => o.id}
        empty={result ? "No organizations match." : "Loading…"}
        footer={
          result &&
          result.meta.last_page > 1 && (
            <div className="flex items-center justify-end gap-2 border-t border-[var(--line)] px-4 py-2.5 text-[12px]">
              <span className="mr-2 text-[var(--tx-2)]">
                {result.meta.total} total · page {result.meta.current_page} of{" "}
                {result.meta.last_page}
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
                disabled={page >= result.meta.last_page}
                onClick={() => setPage(page + 1)}
              >
                Next →
              </Button>
            </div>
          )
        }
        columns={[
          {
            header: "Organization",
            cell: (o) => (
              <Link href={`/organizations/${o.id}`} className={rowLink}>
                {o.name}
                <span className={subLine}>{o.is_platform ? "Main website (/)" : `/${o.slug}`}</span>
              </Link>
            ),
          },
          { header: "Status", cell: (o) => <StatusBadge status={o.status} /> },
          {
            header: "Website",
            cell: (o) =>
              o.website ? (
                <StatusBadge status={o.website.status} tone={websiteTone(o.website.status)} />
              ) : (
                <span className="text-[var(--tx-2)]">{o.is_platform ? "Root site" : "—"}</span>
              ),
          },
          {
            header: "Pages",
            align: "right",
            cell: (o) =>
              o.is_platform ? "—" : `${o.published_pages_count ?? 0}/${o.pages_count ?? 0}`,
          },
          {
            header: "Members",
            align: "right",
            cell: (o) => (o.memberships_count ?? 0).toLocaleString("en-LK"),
          },
          {
            header: "Registration",
            cell: (o) => (
              <StatusBadge
                status={o.registration_enabled ? "open" : "closed"}
                tone={o.registration_enabled ? "good" : "neutral"}
              />
            ),
          },
        ]}
      />
      {open && (
        <CreateOrganization
          onClose={() => setOpen(false)}
          onCreated={(id) => router.push(adminHref(`/organizations/${id}`))}
        />
      )}
    </section>
  );
}

function CreateOrganization({
  onClose,
  onCreated,
}: {
  onClose: () => void;
  onCreated: (id: string) => void;
}) {
  const [name, setName] = useState("");
  const [slug, setSlug] = useState("");
  const [slugTouched, setSlugTouched] = useState(false);
  const [legalName, setLegalName] = useState("");
  const [email, setEmail] = useState("");
  const [phone, setPhone] = useState("");
  const [description, setDescription] = useState("");
  const [primary, setPrimary] = useState(DEFAULT_COLORS.primary);
  const [secondary, setSecondary] = useState(DEFAULT_COLORS.secondary);
  const [enabled, setEnabled] = useState(true);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const effectiveSlug = slugTouched ? slug : suggestSlug(name);
  const slugProblem =
    effectiveSlug && !SLUG_PATTERN.test(effectiveSlug)
      ? "Use lowercase letters, numbers and single hyphens."
      : effectiveSlug && !isOrganizationSlug(effectiveSlug)
        ? "This address is reserved by the main website or too short."
        : undefined;

  async function submit(event: FormEvent) {
    event.preventDefault();
    setBusy(true);
    setError("");
    try {
      const created = await adminApi.post<{ data: OrganizationRow }>("/admin/organizations", {
        name,
        slug: effectiveSlug || null,
        legal_name: legalName || null,
        email: email || null,
        phone: phone || null,
        description: description || null,
        website: { enabled, display_name: name },
        branding: { color_primary: primary, color_secondary: secondary },
      });
      onCreated(created.data.id);
    } catch (cause) {
      setError(describe(cause));
    } finally {
      setBusy(false);
    }
  }

  return (
    <Modal
      open
      wide
      title="New organization"
      description="Creates the organization, its membership settings (registration closed) and a draft website with default pages."
      onClose={onClose}
    >
      <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
        {error && (
          <div className="sm:col-span-2">
            <Alert>{error}</Alert>
          </div>
        )}
        <Field
          label="Name"
          required
          maxLength={150}
          value={name}
          onChange={(e) => setName(e.target.value)}
        />
        <Field
          label="Website address"
          maxLength={60}
          value={effectiveSlug}
          error={slugProblem}
          hint={effectiveSlug ? `Website: /${effectiveSlug}` : "Generated from the name"}
          onChange={(e) => {
            setSlugTouched(true);
            setSlug(e.target.value.toLowerCase());
          }}
        />
        <Field
          label="Legal name"
          maxLength={200}
          value={legalName}
          onChange={(e) => setLegalName(e.target.value)}
        />
        <Field
          label="Contact email"
          type="email"
          maxLength={190}
          value={email}
          onChange={(e) => setEmail(e.target.value)}
        />
        <Field
          label="Contact phone"
          maxLength={40}
          value={phone}
          onChange={(e) => setPhone(e.target.value)}
        />
        <div className="grid grid-cols-2 gap-3">
          <Field
            label="Primary colour"
            type="color"
            value={primary}
            onChange={(e) => setPrimary(e.target.value.toUpperCase())}
          />
          <Field
            label="Secondary colour"
            type="color"
            value={secondary}
            onChange={(e) => setSecondary(e.target.value.toUpperCase())}
          />
        </div>
        <div className="sm:col-span-2">
          <TextareaField
            label="Description"
            rows={3}
            maxLength={1000}
            value={description}
            onChange={(e) => setDescription(e.target.value)}
          />
        </div>
        <div className="sm:col-span-2">
          <CheckField
            label="Create the website"
            description="Unticked, the website is created archived and can be restored later."
            checked={enabled}
            onChange={(e) => setEnabled(e.target.checked)}
          />
        </div>
        <div className="sm:col-span-2">
          <ModalFooter>
            <Button type="button" variant="ghost" onClick={onClose}>
              Cancel
            </Button>
            <Button type="submit" loading={busy} disabled={!!slugProblem}>
              Create organization
            </Button>
          </ModalFooter>
        </div>
      </form>
    </Modal>
  );
}
