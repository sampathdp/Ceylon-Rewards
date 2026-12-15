"use client";

import { useState, type FormEvent } from "react";
import Image from "next/image";
import { ExternalLink, Pencil } from "lucide-react";
import { Button } from "@/admin/components/ui/Button";
import { Card } from "@/admin/components/ui/Card";
import { BackLink, StatStrip } from "@/admin/components/ui/Detail";
import { Field } from "@/admin/components/ui/Field";
import { Alert, Full, SelectField, TextareaField } from "@/admin/components/ui/Form";
import { Modal, ModalFooter } from "@/admin/components/ui/Modal";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { AddMemberButton } from "@/admin/features/customers/AddMemberButton";
import { adminApi } from "@/admin/lib/api/client";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import type { Permission } from "@/admin/lib/auth/permissions";
import { DEFAULT_COLORS } from "@/lib/org-site/theme";
import { BrandingTab } from "./BrandingTab";
import { InvitesTab } from "./InvitesTab";
import { MediaLibrary } from "./MediaLibrary";
import { AccessTab, ActivityTab, ImportsTab, MembersTab, MembershipTab } from "./OperationsTabs";
import {
  Spinner,
  TabBar,
  orgPath,
  useAction,
  useOrganizationAddress,
  useResource,
  websiteTone,
  type OrganizationDetail,
} from "./shared";
import { NavigationTab, PagesTab, WebsiteTab } from "./WebsiteTabs";

type Tab =
  | "overview"
  | "website"
  | "branding"
  | "pages"
  | "navigation"
  | "media"
  | "membership"
  | "members"
  | "invites"
  | "access"
  | "imports"
  | "activity";

/** Each tab with the permission that shows it; website tabs only exist for non-platform organizations. */
const TABS: { key: Tab; label: string; permission: Permission; website?: boolean }[] = [
  { key: "overview", label: "Overview", permission: "organizations.view" },
  { key: "website", label: "Website", permission: "organization-websites.view", website: true },
  { key: "branding", label: "Branding", permission: "organization-branding.view", website: true },
  { key: "pages", label: "Pages", permission: "organization-pages.view", website: true },
  {
    key: "navigation",
    label: "Navigation",
    permission: "organization-navigation.view",
    website: true,
  },
  { key: "media", label: "Media", permission: "organization-media.view", website: true },
  { key: "membership", label: "Membership", permission: "organizations.view" },
  { key: "members", label: "Members & reports", permission: "organization-memberships.view" },
  { key: "invites", label: "Invites", permission: "organizations.view" },
  { key: "access", label: "Partners & admins", permission: "organizations.view" },
  { key: "imports", label: "Employee imports", permission: "employee-imports.manage" },
  { key: "activity", label: "Activity", permission: "audit-logs.view" },
];

export function OrganizationDetailView() {
  const session = useAdminSession();
  const { organization: id } = useOrganizationAddress();
  const resource = useResource<OrganizationDetail>(id ? orgPath(id) : null);
  const [tab, setTab] = useState<Tab>("overview");
  const [editing, setEditing] = useState(false);
  const org = resource.data;

  if (!org)
    return (
      <section>
        <BackLink href="/organizations">All organizations</BackLink>
        <PageHeader title="Organization" />
        {resource.error ? <Alert>{resource.error}</Alert> : <Spinner />}
      </section>
    );

  const tabs = TABS.filter((t) => can(session, t.permission) && (!t.website || !org.is_platform));
  const active = tabs.some((t) => t.key === tab) ? tab : "overview";

  return (
    <section>
      <BackLink href="/organizations">All organizations</BackLink>
      <PageHeader
        title={org.name}
        description={
          <span className="flex flex-wrap items-center gap-2">
            <StatusBadge status={org.status} />
            {org.website && (
              <StatusBadge
                status={`website ${org.website.status}`}
                tone={websiteTone(org.website.status)}
              />
            )}
            <StatusBadge
              status={org.registration_enabled ? "registration open" : "registration closed"}
              tone={org.registration_enabled ? "good" : "neutral"}
            />
            <span className="num">{org.is_platform ? "Main website /" : `/${org.slug}`}</span>
          </span>
        }
        actions={
          <>
            {can(session, "customers.create") && <AddMemberButton organization={org.id} />}
            {can(session, "organizations.update") && (
              <Button variant="secondary" onClick={() => setEditing(true)}>
                <Pencil className="size-4" aria-hidden /> Edit details
              </Button>
            )}
          </>
        }
      />
      <TabBar tabs={tabs.map((t) => [t.key, t.label] as const)} active={active} onChange={setTab} />

      {active === "overview" && <Overview org={org} />}
      {active === "website" && <WebsiteTab id={org.id} onChanged={resource.reload} />}
      {active === "branding" && (
        <BrandingTab id={org.id} name={org.website?.display_name || org.name} slug={org.slug} />
      )}
      {active === "pages" && <PagesTab id={org.id} />}
      {active === "navigation" && <NavigationTab id={org.id} />}
      {active === "media" && <MediaLibrary id={org.id} />}
      {active === "membership" && <MembershipTab id={org.id} isPlatform={org.is_platform} />}
      {active === "members" && <MembersTab id={org.id} />}
      {active === "invites" && (
        <InvitesTab id={org.id} name={org.website?.display_name || org.name} />
      )}
      {active === "access" && <AccessTab id={org.id} />}
      {active === "imports" && <ImportsTab id={org.id} />}
      {active === "activity" && <ActivityTab id={org.id} />}

      {editing && (
        <EditDetails
          org={org}
          onClose={() => setEditing(false)}
          onSaved={(next) => {
            resource.setData(next);
            setEditing(false);
          }}
        />
      )}
    </section>
  );
}

function Overview({ org }: { org: OrganizationDetail }) {
  const logo = org.branding.assets.logo;
  return (
    <div className="space-y-4">
      <Card>
        <div className="flex flex-wrap items-start gap-4">
          {logo?.url ? (
            <Image
              src={logo.url}
              alt=""
              width={64}
              height={64}
              unoptimized
              className="size-16 rounded-xl border border-[var(--line)] object-contain"
            />
          ) : (
            <div
              className="grid size-16 place-items-center rounded-xl text-2xl font-bold"
              style={{
                background: org.branding.colors.primary ?? DEFAULT_COLORS.primary,
                color: org.branding.colors.secondary ?? "#DFB74A",
              }}
            >
              {org.name.charAt(0)}
            </div>
          )}
          <div className="min-w-0 flex-1 text-[13px] leading-6 text-[var(--tx-1)]">
            {org.legal_name && <p className="font-semibold text-[var(--tx-0)]">{org.legal_name}</p>}
            <p>{org.description || "No description yet."}</p>
            <p className="text-[var(--tx-2)]">
              {[org.email, org.phone, org.website_url].filter(Boolean).join(" · ")}
            </p>
            {org.website?.status === "published" && org.status === "active" && (
              <a
                href={org.website.path}
                target="_blank"
                rel="noreferrer"
                className="mt-1 inline-flex items-center gap-1 font-semibold text-[var(--ac-bright)] hover:underline"
              >
                Open website <ExternalLink className="size-3.5" aria-hidden />
              </a>
            )}
          </div>
        </div>
        <div className="mt-5 border-t border-[var(--line)] pt-5">
          <StatStrip
            items={[
              {
                label: "Active members",
                value: <span className="num">{org.stats.active_memberships}</span>,
              },
              {
                label: "Pending applications",
                value: <span className="num">{org.stats.pending_applications}</span>,
              },
              { label: "Partners", value: <span className="num">{org.stats.partners}</span> },
              { label: "Offers", value: <span className="num">{org.stats.offers}</span> },
              {
                label: "Administrators",
                value: <span className="num">{org.stats.administrators}</span>,
              },
              ...(org.is_platform
                ? []
                : [
                    {
                      label: "Published pages",
                      value: (
                        <span className="num">{`${org.published_pages_count ?? 0}/${org.pages_count ?? 0}`}</span>
                      ),
                    },
                  ]),
            ]}
          />
        </div>
      </Card>
      {org.is_platform && (
        <Alert tone="info">
          This is the Ceylon Rewards platform organization. Its public website is the main site at
          /, so it has no organization website, and its registration stays open.
        </Alert>
      )}
    </div>
  );
}

function EditDetails({
  org,
  onClose,
  onSaved,
}: {
  org: OrganizationDetail;
  onClose: () => void;
  onSaved: (org: OrganizationDetail) => void;
}) {
  const session = useAdminSession();
  const action = useAction();
  const [form, setForm] = useState({
    name: org.name,
    slug: org.slug,
    legal_name: org.legal_name ?? "",
    description: org.description ?? "",
    email: org.email ?? "",
    phone: org.phone ?? "",
    website_url: org.website_url ?? "",
    address: org.address ?? "",
    status: org.status,
  });
  const canSlug = can(session, "organizations.manage") && !org.is_platform;
  const canStatus = can(session, "organizations.suspend") && !org.is_platform;

  async function save(event: FormEvent) {
    event.preventDefault();
    const body: Record<string, unknown> = {
      name: form.name,
      legal_name: form.legal_name || null,
      description: form.description || null,
      email: form.email || null,
      phone: form.phone || null,
      website_url: form.website_url || null,
      address: form.address || null,
    };
    if (canSlug && form.slug !== org.slug) {
      if (
        !window.confirm(
          `Change the website address to /${form.slug}? Links to /${org.slug} stop working.`,
        )
      )
        return;
      body.slug = form.slug;
    }
    if (canStatus && form.status !== org.status) body.status = form.status;
    const saved = await action.run(
      () => adminApi.put<{ data: OrganizationDetail }>(orgPath(org.id), body),
      "Saved.",
    );
    if (saved) onSaved(saved.data);
  }

  return (
    <Modal open wide title="Organization details" onClose={onClose}>
      <form onSubmit={save} className="grid gap-4 sm:grid-cols-2">
        {action.error && (
          <div className="sm:col-span-2">
            <Alert>{action.error}</Alert>
          </div>
        )}
        <Field
          label="Name"
          required
          maxLength={150}
          value={form.name}
          onChange={(e) => setForm({ ...form, name: e.target.value })}
        />
        <Field
          label="Website address"
          disabled={!canSlug}
          pattern="[a-z0-9]+(-[a-z0-9]+)*"
          maxLength={60}
          value={form.slug}
          hint={
            canSlug ? "Changing it breaks existing links." : "Only platform managers can change it."
          }
          onChange={(e) => setForm({ ...form, slug: e.target.value.toLowerCase() })}
        />
        <Field
          label="Legal name"
          maxLength={200}
          value={form.legal_name}
          onChange={(e) => setForm({ ...form, legal_name: e.target.value })}
        />
        <SelectField
          label="Status"
          disabled={!canStatus}
          value={form.status}
          onChange={(e) =>
            setForm({ ...form, status: e.target.value as OrganizationDetail["status"] })
          }
        >
          <option value="active">Active</option>
          <option value="suspended">Suspended (members lose benefits, website offline)</option>
          <option value="inactive">Inactive</option>
        </SelectField>
        <Field
          label="Email"
          type="email"
          maxLength={190}
          value={form.email}
          onChange={(e) => setForm({ ...form, email: e.target.value })}
        />
        <Field
          label="Phone"
          maxLength={40}
          value={form.phone}
          onChange={(e) => setForm({ ...form, phone: e.target.value })}
        />
        <Field
          label="Company website"
          type="url"
          maxLength={255}
          value={form.website_url}
          onChange={(e) => setForm({ ...form, website_url: e.target.value })}
        />
        <Full>
          <TextareaField
            label="Address"
            rows={2}
            maxLength={500}
            value={form.address}
            onChange={(e) => setForm({ ...form, address: e.target.value })}
          />
        </Full>
        <Full>
          <TextareaField
            label="Description"
            rows={3}
            maxLength={1000}
            value={form.description}
            onChange={(e) => setForm({ ...form, description: e.target.value })}
          />
        </Full>
        <div className="sm:col-span-2">
          <ModalFooter>
            <Button type="button" variant="ghost" onClick={onClose}>
              Cancel
            </Button>
            <Button type="submit" loading={action.busy}>
              Save
            </Button>
          </ModalFooter>
        </div>
      </form>
    </Modal>
  );
}
