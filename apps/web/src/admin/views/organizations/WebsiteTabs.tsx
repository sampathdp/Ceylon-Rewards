"use client";

import { useState, type FormEvent } from "react";
import {
  ArrowDown,
  ArrowUp,
  ExternalLink,
  Eye,
  FileText,
  Globe,
  History,
  PenLine,
  Plus,
  Trash2,
} from "lucide-react";
import { Button, LinkButton } from "@/admin/components/ui/Button";
import { Card, Kpi } from "@/admin/components/ui/Card";
import { DataTable, rowLink, subLine } from "@/admin/components/ui/DataTable";
import { Field } from "@/admin/components/ui/Field";
import { Alert, CheckField, Full, SelectField, TextareaField } from "@/admin/components/ui/Form";
import Link from "@/admin/components/ui/Link";
import { Modal, ModalFooter } from "@/admin/components/ui/Modal";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { adminApi } from "@/admin/lib/api/client";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import {
  Section,
  Spinner,
  orgPath,
  useAction,
  useResource,
  websiteTone,
  type PageSummary,
  type Website,
} from "./shared";

const SOCIAL = [
  "facebook",
  "instagram",
  "linkedin",
  "x",
  "youtube",
  "tiktok",
  "whatsapp",
  "website",
] as const;

export function WebsiteTab({ id, onChanged }: { id: string; onChanged: () => void }) {
  const session = useAdminSession();
  const manage = can(session, "organization-websites.manage");
  const publish = can(session, "organization-websites.publish");
  const suspend = can(session, "organizations.suspend");
  const resource = useResource<Website>(orgPath(id, "/website"));
  const action = useAction();
  const [draft, setDraft] = useState<Website | null>(null);
  const site = draft ?? resource.data;

  if (resource.error) return <Alert>{resource.error}</Alert>;
  if (!site) return <Spinner />;
  const set = (patch: Partial<Website>) => setDraft({ ...site, ...patch });

  async function save(event: FormEvent) {
    event.preventDefault();
    if (!site) return;
    const saved = await action.run(
      () =>
        adminApi.put<{ data: Website }>(orgPath(id, "/website"), {
          display_name: site.display_name,
          tagline: site.tagline || null,
          default_language: site.default_language,
          contact_email: site.contact_email || null,
          contact_phone: site.contact_phone || null,
          contact_address: site.contact_address || null,
          seo_title: site.seo_title || null,
          seo_description: site.seo_description || null,
          social_links: site.social_links.filter((s) => s.url.trim() !== ""),
        }),
      "Website settings saved.",
    );
    if (saved) {
      resource.setData(saved.data);
      setDraft(null);
    }
  }
  async function transition(path: string, body: unknown, done: string, confirmText?: string) {
    if (confirmText && !window.confirm(confirmText)) return;
    const result = await action.run(
      () => adminApi.post<{ data: Website }>(orgPath(id, path), body),
      done,
    );
    if (result) {
      resource.setData(result.data);
      setDraft(null);
      onChanged();
    }
  }

  return (
    <div className="space-y-4">
      {action.error && <Alert>{action.error}</Alert>}
      {action.success && <Alert tone="ok">{action.success}</Alert>}
      <Card>
        <div className="flex flex-wrap items-center gap-3">
          <StatusBadge status={site.status} tone={websiteTone(site.status)} />
          {site.public ? (
            <a
              href={site.path}
              target="_blank"
              rel="noreferrer"
              className="inline-flex items-center gap-1 text-[13px] font-semibold text-[var(--ac-bright)] hover:underline"
            >
              {site.path} <ExternalLink className="size-3.5" aria-hidden />
            </a>
          ) : (
            <span className="text-[13px] text-[var(--tx-2)]">Not public · {site.path}</span>
          )}
          <span className="ml-auto flex flex-wrap gap-2">
            <LinkButton variant="secondary" href={`/organizations/${id}/preview/home`}>
              <Eye className="size-4" aria-hidden /> Preview
            </LinkButton>
            {publish && (site.status === "draft" || site.status === "published") && (
              <Button
                loading={action.busy}
                onClick={() => transition("/website/publish", undefined, "Website published.")}
              >
                {site.status === "published" ? "Republish" : "Publish website"}
              </Button>
            )}
            {publish && site.status === "published" && (
              <Button
                variant="secondary"
                disabled={action.busy}
                onClick={() =>
                  transition(
                    "/website/unpublish",
                    undefined,
                    "Website unpublished.",
                    "Take this website offline? Its address will show “not found”.",
                  )
                }
              >
                Unpublish
              </Button>
            )}
            {suspend && site.status !== "suspended" && site.status !== "archived" && (
              <Button
                variant="danger"
                disabled={action.busy}
                onClick={() =>
                  transition(
                    "/website/status",
                    { status: "suspended" },
                    "Website suspended.",
                    "Suspend this website? It goes offline immediately.",
                  )
                }
              >
                Suspend
              </Button>
            )}
            {suspend && (site.status === "suspended" || site.status === "archived") && (
              <Button
                variant="secondary"
                disabled={action.busy}
                onClick={() =>
                  transition("/website/status", { status: "draft" }, "Website restored to draft.")
                }
              >
                Restore to draft
              </Button>
            )}
            {suspend && site.status !== "archived" && (
              <Button
                variant="ghost"
                disabled={action.busy}
                onClick={() =>
                  transition(
                    "/website/status",
                    { status: "archived" },
                    "Website archived.",
                    "Archive this website? It goes offline and editing is locked until restored.",
                  )
                }
              >
                Archive
              </Button>
            )}
          </span>
        </div>
        <div
          className="mt-4 grid gap-3"
          style={{ gridTemplateColumns: "repeat(auto-fit, minmax(150px, 1fr))" }}
        >
          <Kpi icon={FileText} label="Pages" value={site.pages.total} tone="blue" />
          <Kpi icon={Globe} label="Published" value={site.pages.published} tone="green" />
          <Kpi icon={PenLine} label="Drafts" value={site.pages.draft} tone="amber" />
          <Kpi
            icon={History}
            label="Unpublished changes"
            value={site.pages.changed}
            tone={site.pages.changed ? "amber" : "green"}
          />
        </div>
      </Card>
      <Card>
        <form onSubmit={save}>
          <fieldset disabled={!manage || action.busy || site.status === "archived"}>
            <Section title="Website">
              <Field
                label="Display name"
                required
                maxLength={150}
                value={site.display_name}
                onChange={(e) => set({ display_name: e.target.value })}
              />
              <Field
                label="Tagline"
                maxLength={200}
                value={site.tagline ?? ""}
                onChange={(e) => set({ tagline: e.target.value })}
              />
              <SelectField
                label="Language"
                value={site.default_language}
                onChange={(e) =>
                  set({ default_language: e.target.value as Website["default_language"] })
                }
              >
                <option value="en">English</option>
                <option value="si">Sinhala</option>
                <option value="ta">Tamil</option>
              </SelectField>
            </Section>
            <Section title="Contact" sub="Shown in the footer and the contact block.">
              <Field
                label="Email"
                type="email"
                maxLength={190}
                value={site.contact_email ?? ""}
                onChange={(e) => set({ contact_email: e.target.value })}
              />
              <Field
                label="Phone"
                maxLength={40}
                value={site.contact_phone ?? ""}
                onChange={(e) => set({ contact_phone: e.target.value })}
              />
              <Full>
                <TextareaField
                  label="Address"
                  rows={2}
                  maxLength={500}
                  value={site.contact_address ?? ""}
                  onChange={(e) => set({ contact_address: e.target.value })}
                />
              </Full>
            </Section>
            <Section title="Search engines">
              <Field
                label="SEO title"
                maxLength={150}
                value={site.seo_title ?? ""}
                onChange={(e) => set({ seo_title: e.target.value })}
              />
              <Full>
                <TextareaField
                  label="SEO description"
                  rows={2}
                  maxLength={320}
                  value={site.seo_description ?? ""}
                  onChange={(e) => set({ seo_description: e.target.value })}
                />
              </Full>
            </Section>
            <Section title="Social links" sub="https:// addresses only.">
              <Full>
                <ul className="space-y-2">
                  {site.social_links.map((s, i) => (
                    <li key={i} className="grid items-end gap-2 sm:grid-cols-[160px_1fr_auto]">
                      <SelectField
                        label="Network"
                        value={s.platform}
                        onChange={(e) =>
                          set({
                            social_links: site.social_links.map((x, j) =>
                              j === i ? { ...x, platform: e.target.value } : x,
                            ),
                          })
                        }
                      >
                        {SOCIAL.map((p) => (
                          <option key={p} value={p}>
                            {p}
                          </option>
                        ))}
                      </SelectField>
                      <Field
                        label="Address"
                        type="url"
                        pattern="https://.*"
                        value={s.url}
                        onChange={(e) =>
                          set({
                            social_links: site.social_links.map((x, j) =>
                              j === i ? { ...x, url: e.target.value } : x,
                            ),
                          })
                        }
                      />
                      <Button
                        type="button"
                        variant="ghost"
                        aria-label="Remove link"
                        onClick={() =>
                          set({ social_links: site.social_links.filter((_, j) => j !== i) })
                        }
                      >
                        <Trash2 className="size-4" aria-hidden />
                      </Button>
                    </li>
                  ))}
                </ul>
                {site.social_links.length < 8 && (
                  <Button
                    type="button"
                    size="sm"
                    variant="secondary"
                    className="mt-2"
                    onClick={() =>
                      set({
                        social_links: [...site.social_links, { platform: "facebook", url: "" }],
                      })
                    }
                  >
                    <Plus className="size-3.5" aria-hidden /> Add link
                  </Button>
                )}
              </Full>
            </Section>
          </fieldset>
          {manage && (
            <div className="flex justify-end">
              <Button type="submit" loading={action.busy}>
                Save website settings
              </Button>
            </div>
          )}
        </form>
      </Card>
    </div>
  );
}

export function PagesTab({ id }: { id: string }) {
  const session = useAdminSession();
  const list = useResource<PageSummary[]>(orgPath(id, "/pages"));
  const action = useAction();
  const [creating, setCreating] = useState(false);
  const [title, setTitle] = useState("");
  const [slug, setSlug] = useState("");
  const pages = list.data;

  async function create(event: FormEvent) {
    event.preventDefault();
    const created = await action.run(
      () => adminApi.post(orgPath(id, "/pages"), { title, slug }),
      "Page created as a draft.",
    );
    if (created !== null) {
      setCreating(false);
      setTitle("");
      setSlug("");
      list.reload();
    }
  }
  async function move(index: number, by: -1 | 1) {
    if (!pages) return;
    const order = pages.map((p) => p.id);
    const [item] = order.splice(index, 1);
    order.splice(index + by, 0, item);
    const result = await action.run(() =>
      adminApi.put<{ data: PageSummary[] }>(orgPath(id, "/pages-order"), { pages: order }),
    );
    if (result) list.setData(result.data);
  }
  async function act(page: PageSummary, what: "publish" | "unpublish" | "delete") {
    if (
      what === "delete" &&
      !window.confirm(`Delete the page “${page.title}”? This cannot be undone.`)
    )
      return;
    const done = await action.run(
      () =>
        what === "delete"
          ? adminApi.delete(orgPath(id, `/pages/${page.id}`))
          : adminApi.post(orgPath(id, `/pages/${page.id}/${what}`)),
      { publish: "Page published.", unpublish: "Page unpublished.", delete: "Page deleted." }[what],
    );
    if (done !== null) list.reload();
  }

  if (list.error) return <Alert>{list.error}</Alert>;
  if (!pages) return <Spinner />;
  return (
    <div className="space-y-3">
      {action.error && <Alert>{action.error}</Alert>}
      {action.success && <Alert tone="ok">{action.success}</Alert>}
      {can(session, "organization-pages.create") && (
        <div className="flex justify-end">
          <Button onClick={() => setCreating(true)}>
            <Plus className="size-4" aria-hidden /> New page
          </Button>
        </div>
      )}
      <DataTable
        rows={pages}
        rowKey={(p) => p.id}
        empty="No pages."
        columns={[
          {
            header: "Page",
            cell: (p) => (
              <Link href={`/organizations/${id}/pages/${p.id}`} className={rowLink}>
                {p.title}
                <span className={subLine}>{p.path}</span>
              </Link>
            ),
          },
          {
            header: "Status",
            cell: (p) => (
              <span className="flex flex-wrap gap-1">
                <StatusBadge status={p.status} />
                {p.has_unpublished_changes && p.status === "published" && (
                  <StatusBadge status="changes pending" tone="warn" />
                )}
                {!p.is_visible && <StatusBadge status="hidden" tone="neutral" />}
              </span>
            ),
          },
          {
            header: "Updated",
            cell: (p) => (p.updated_at ? new Date(p.updated_at).toLocaleString("en-LK") : "—"),
          },
          {
            header: "",
            align: "right",
            cell: (p) => {
              const i = pages.indexOf(p);
              return (
                <span className="flex justify-end gap-1">
                  {can(session, "organization-pages.update") && (
                    <>
                      <Button
                        size="sm"
                        variant="ghost"
                        aria-label="Move up"
                        disabled={i === 0 || action.busy}
                        onClick={() => move(i, -1)}
                      >
                        <ArrowUp className="size-3.5" aria-hidden />
                      </Button>
                      <Button
                        size="sm"
                        variant="ghost"
                        aria-label="Move down"
                        disabled={i === pages.length - 1 || action.busy}
                        onClick={() => move(i, 1)}
                      >
                        <ArrowDown className="size-3.5" aria-hidden />
                      </Button>
                    </>
                  )}
                  <LinkButton
                    size="sm"
                    variant="ghost"
                    href={`/organizations/${id}/preview/${p.slug}`}
                  >
                    Preview
                  </LinkButton>
                  {can(session, "organization-pages.publish") &&
                    (p.status === "draft" || p.has_unpublished_changes) && (
                      <Button
                        size="sm"
                        variant="ok"
                        disabled={action.busy}
                        onClick={() => act(p, "publish")}
                      >
                        Publish
                      </Button>
                    )}
                  {can(session, "organization-pages.publish") &&
                    p.status === "published" &&
                    p.template !== "home" && (
                      <Button
                        size="sm"
                        variant="ghost"
                        disabled={action.busy}
                        onClick={() => act(p, "unpublish")}
                      >
                        Unpublish
                      </Button>
                    )}
                  {can(session, "organization-pages.delete") && p.template !== "home" && (
                    <Button
                      size="sm"
                      variant="ghost"
                      aria-label={`Delete ${p.title}`}
                      disabled={action.busy}
                      onClick={() => act(p, "delete")}
                    >
                      <Trash2 className="size-3.5" aria-hidden />
                    </Button>
                  )}
                </span>
              );
            },
          },
        ]}
      />
      {creating && (
        <Modal
          open
          title="New page"
          description="Pages start as drafts with a heading block."
          onClose={() => setCreating(false)}
        >
          <form onSubmit={create} className="space-y-4">
            {action.error && <Alert>{action.error}</Alert>}
            <Field
              label="Title"
              required
              maxLength={150}
              value={title}
              onChange={(e) => {
                setTitle(e.target.value);
                setSlug(
                  e.target.value
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, "-")
                    .replace(/^-+|-+$/g, "")
                    .slice(0, 60),
                );
              }}
            />
            <Field
              label="Address"
              required
              pattern="[a-z0-9]+(-[a-z0-9]+)*"
              maxLength={60}
              value={slug}
              hint={`/{organization}/${slug || "page"}`}
              onChange={(e) => setSlug(e.target.value)}
            />
            <ModalFooter>
              <Button type="button" variant="ghost" onClick={() => setCreating(false)}>
                Cancel
              </Button>
              <Button type="submit" loading={action.busy}>
                Create page
              </Button>
            </ModalFooter>
          </form>
        </Modal>
      )}
    </div>
  );
}

type NavItem = {
  id?: string;
  label: string;
  placement: "header" | "footer";
  page_id: string | null;
  url: string | null;
  is_visible: boolean;
  open_in_new_tab: boolean;
  page_title?: string | null;
  page_published?: boolean | null;
};
type Navigation = {
  items: NavItem[];
  pages: { id: string; title: string; slug: string; status: string }[];
};

export function NavigationTab({ id }: { id: string }) {
  const session = useAdminSession();
  const manage = can(session, "organization-navigation.manage");
  const resource = useResource<Navigation>(orgPath(id, "/navigation"));
  const action = useAction();
  const [edited, setItems] = useState<NavItem[] | null>(null);

  if (resource.error) return <Alert>{resource.error}</Alert>;
  if (!resource.data) return <Spinner />;
  const items = edited ?? resource.data.items;
  const pages = resource.data.pages;
  const set = (i: number, patch: Partial<NavItem>) =>
    setItems(items.map((x, j) => (j === i ? { ...x, ...patch } : x)));
  const move = (i: number, by: -1 | 1) => {
    const next = [...items];
    const [item] = next.splice(i, 1);
    next.splice(i + by, 0, item);
    setItems(next);
  };

  async function save(event: FormEvent) {
    event.preventDefault();
    if (!items) return;
    const saved = await action.run(
      () =>
        adminApi.put<{ data: Navigation }>(orgPath(id, "/navigation"), {
          items: items.map((i) => ({
            label: i.label,
            placement: i.placement,
            page_id: i.page_id || null,
            url: i.page_id ? null : i.url || null,
            is_visible: i.is_visible,
            open_in_new_tab: i.open_in_new_tab,
          })),
        }),
      "Menus saved.",
    );
    if (saved) {
      resource.setData(saved.data);
      setItems(null);
    }
  }

  return (
    <form onSubmit={save} className="space-y-4">
      {action.error && <Alert>{action.error}</Alert>}
      {action.success && <Alert tone="ok">{action.success}</Alert>}
      {(["header", "footer"] as const).map((placement) => (
        <Card key={placement}>
          <h3 className="eyebrow mb-3">{placement === "header" ? "Header menu" : "Footer menu"}</h3>
          <fieldset disabled={!manage || action.busy}>
            <ul className="space-y-3">
              {items.map((item, i) =>
                item.placement !== placement ? null : (
                  <li
                    key={i}
                    className="grid items-end gap-2 rounded-xl border border-[var(--line-soft)] p-3 lg:grid-cols-[1fr_1.3fr_auto]"
                  >
                    <Field
                      label="Label"
                      required
                      maxLength={40}
                      value={item.label}
                      onChange={(e) => set(i, { label: e.target.value })}
                    />
                    <div className="grid gap-2 sm:grid-cols-2">
                      <SelectField
                        label="Links to"
                        value={item.page_id ?? ""}
                        onChange={(e) => set(i, { page_id: e.target.value || null })}
                      >
                        <option value="">An address…</option>
                        {pages.map((p) => (
                          <option key={p.id} value={p.id}>
                            {p.title}
                            {p.status === "published" ? "" : " (draft)"}
                          </option>
                        ))}
                      </SelectField>
                      {!item.page_id && (
                        <Field
                          label="Address"
                          required
                          maxLength={500}
                          placeholder="https://… or /path"
                          value={item.url ?? ""}
                          onChange={(e) => set(i, { url: e.target.value })}
                        />
                      )}
                    </div>
                    <span className="flex flex-wrap items-center gap-1">
                      <CheckField
                        label="Visible"
                        checked={item.is_visible}
                        onChange={(e) => set(i, { is_visible: e.target.checked })}
                      />
                      <CheckField
                        label="New tab"
                        checked={item.open_in_new_tab}
                        onChange={(e) => set(i, { open_in_new_tab: e.target.checked })}
                      />
                      <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        aria-label="Move up"
                        onClick={() => move(i, -1)}
                        disabled={i === 0}
                      >
                        <ArrowUp className="size-3.5" aria-hidden />
                      </Button>
                      <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        aria-label="Move down"
                        onClick={() => move(i, 1)}
                        disabled={i === items.length - 1}
                      >
                        <ArrowDown className="size-3.5" aria-hidden />
                      </Button>
                      <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        aria-label="Remove item"
                        onClick={() => setItems(items.filter((_, j) => j !== i))}
                      >
                        <Trash2 className="size-3.5" aria-hidden />
                      </Button>
                    </span>
                    {item.page_id && item.page_published === false && (
                      <p className="text-[12px] text-[var(--warn)] lg:col-span-3">
                        This page is not published: the link is hidden on the live site.
                      </p>
                    )}
                  </li>
                ),
              )}
            </ul>
            <Button
              type="button"
              size="sm"
              variant="secondary"
              className="mt-3"
              onClick={() =>
                setItems([
                  ...items,
                  {
                    label: "",
                    placement,
                    page_id: pages[0]?.id ?? null,
                    url: null,
                    is_visible: true,
                    open_in_new_tab: false,
                  },
                ])
              }
            >
              <Plus className="size-3.5" aria-hidden /> Add item
            </Button>
          </fieldset>
        </Card>
      ))}
      {manage && (
        <div className="flex justify-end">
          <Button type="submit" loading={action.busy}>
            Save menus
          </Button>
        </div>
      )}
    </form>
  );
}
