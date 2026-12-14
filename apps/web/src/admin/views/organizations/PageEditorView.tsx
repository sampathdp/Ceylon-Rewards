"use client";

import { useEffect, useMemo, useState } from "react";
import { ArrowDown, ArrowUp, Copy, Eye, Plus, Trash2 } from "lucide-react";
import { Button, LinkButton } from "@/admin/components/ui/Button";
import { Card } from "@/admin/components/ui/Card";
import { BackLink } from "@/admin/components/ui/Detail";
import { Field } from "@/admin/components/ui/Field";
import { Alert, CheckField, SelectField, TextareaField } from "@/admin/components/ui/Form";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { adminApi } from "@/admin/lib/api/client";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { Blocks } from "@/components/org-site/Blocks";
import { orgFontVariables } from "@/components/org-site/fonts";
import { SiteShell } from "@/components/org-site/SiteShell";
import type {
  Block,
  BlockType,
  Site,
  SiteImage,
  SiteMembership,
  SitePage,
} from "@/lib/org-site/types";
import { MediaPicker } from "./MediaLibrary";
import {
  Spinner,
  describe,
  orgPath,
  useAction,
  useOrganizationAddress,
  type PageSummary,
} from "./shared";

type PageDetail = PageSummary & {
  seo_title: string | null;
  meta_description: string | null;
  og_image: SiteImage | null;
  blocks: Block[];
  lock_version: number;
  block_types: BlockType[];
  icons: string[];
};

type Preview = { site: Site; page: SitePage; membership: SiteMembership };

/** Client mirror of the API's BlockSchema: drives the form; the API re-validates everything. */
type FieldSpec =
  | {
      key: string;
      label: string;
      kind: "text";
      max: number;
      required?: boolean;
      multiline?: boolean;
    }
  | { key: string; label: string; kind: "enum"; options: string[] }
  | { key: string; label: string; kind: "bool" }
  | { key: string; label: string; kind: "int"; min: number; max: number }
  | { key: string; label: string; kind: "media"; required?: boolean }
  | { key: string; label: string; kind: "link"; required?: boolean }
  | { key: string; label: string; kind: "icon" }
  | { key: string; label: string; kind: "nodes" }
  | { key: string; label: string; kind: "list"; min: number; max: number; of: FieldSpec[] };

const heading: FieldSpec = { key: "heading", label: "Heading", kind: "text", max: 150 };
const intro: FieldSpec = {
  key: "intro",
  label: "Introduction",
  kind: "text",
  max: 500,
  multiline: true,
};
const catalogue: FieldSpec[] = [
  heading,
  intro,
  { key: "mode", label: "Show", kind: "enum", options: ["featured", "all"] },
  { key: "limit", label: "How many", kind: "int", min: 1, max: 24 },
  { key: "show_search", label: "Show a search box", kind: "bool" },
];

type BlockSpec = { label: string; fields: FieldSpec[]; defaults: Record<string, unknown> };

/**
 * The Ceylon Rewards website's own sections (`cr_*`). Every field is optional: whatever is left
 * empty shows the main site's text or photograph.
 */
const crCopy: FieldSpec[] = [
  { key: "eyebrow", label: "Small title", kind: "text", max: 60 },
  { key: "heading", label: "Heading", kind: "text", max: 150 },
  { key: "heading_accent", label: "Heading, gold part", kind: "text", max: 150 },
  { key: "intro", label: "Introduction", kind: "text", max: 500, multiline: true },
];
const crButton: FieldSpec = { key: "button", label: "Button", kind: "link" };
const crCrumb: FieldSpec = { key: "crumb", label: "Breadcrumb name", kind: "text", max: 40 };

const MAIN_SITE_SPEC: Record<Extract<BlockType, `cr_${string}`>, BlockSpec> = {
  cr_hero: {
    label: "Main site · Hero",
    fields: [
      ...crCopy,
      { key: "primary_cta", label: "Main button", kind: "link" },
      { key: "secondary_cta", label: "Second button", kind: "link" },
      { key: "rating", label: "Rating", kind: "text", max: 20 },
      { key: "members", label: "Members note", kind: "text", max: 80 },
      {
        key: "slides",
        label: "Background slides (empty: main site photographs)",
        kind: "list",
        min: 0,
        max: 8,
        of: [
          { key: "image", label: "Image", kind: "media", required: true },
          { key: "label", label: "Short name", kind: "text", max: 40 },
          { key: "title", label: "Title", kind: "text", max: 100 },
          { key: "region", label: "Region", kind: "text", max: 60 },
          { key: "highlight", label: "Highlight", kind: "text", max: 100 },
        ],
      },
    ],
    defaults: {},
  },
  cr_stats: {
    label: "Main site · Figures",
    fields: [
      {
        key: "items",
        label: "Figures (empty: live partner, offer and district counts)",
        kind: "list",
        min: 0,
        max: 4,
        of: [
          { key: "value", label: "Value", kind: "text", max: 20, required: true },
          { key: "label", label: "Label", kind: "text", max: 60, required: true },
        ],
      },
    ],
    defaults: {},
  },
  cr_categories: { label: "Main site · Categories", fields: crCopy, defaults: {} },
  cr_partners: {
    label: "Main site · Featured partners",
    fields: [...crCopy, crButton],
    defaults: {},
  },
  cr_offers: { label: "Main site · Special offers", fields: [...crCopy, crButton], defaults: {} },
  cr_experiences: {
    label: "Main site · Experiences",
    fields: [
      ...crCopy,
      { key: "tag", label: "Card tag", kind: "text", max: 40 },
      {
        key: "items",
        label: "Cards (empty: main site cards)",
        kind: "list",
        min: 0,
        max: 12,
        of: [
          { key: "title", label: "Title", kind: "text", max: 80, required: true },
          { key: "text", label: "Text", kind: "text", max: 200 },
          { key: "image", label: "Image", kind: "media" },
          { key: "link", label: "Link", kind: "link" },
        ],
      },
    ],
    defaults: {},
  },
  cr_membership: {
    label: "Main site · Membership card",
    fields: [
      ...crCopy,
      { key: "note", label: "Note under the card", kind: "text", max: 150 },
      { key: "button", label: "Button (empty: none)", kind: "link" },
    ],
    defaults: {},
  },
  cr_steps: {
    label: "Main site · How it works steps",
    fields: [
      ...crCopy,
      {
        key: "items",
        label: "Steps (empty: main site steps)",
        kind: "list",
        min: 0,
        max: 6,
        of: [
          { key: "label", label: "Small title", kind: "text", max: 40 },
          { key: "title", label: "Title", kind: "text", max: 80, required: true },
          { key: "text", label: "Text", kind: "text", max: 400, multiline: true },
        ],
      },
    ],
    defaults: {},
  },
  cr_qr: {
    label: "Main site · QR verification",
    fields: [
      ...crCopy,
      {
        key: "items",
        label: "Steps (empty: main site steps)",
        kind: "list",
        min: 0,
        max: 3,
        of: [
          { key: "title", label: "Title", kind: "text", max: 80, required: true },
          { key: "text", label: "Text", kind: "text", max: 200 },
        ],
      },
      { key: "result", label: "Result headline", kind: "text", max: 40 },
      { key: "result_label", label: "Result label", kind: "text", max: 60 },
      { key: "result_note", label: "Result note", kind: "text", max: 80 },
    ],
    defaults: {},
  },
  cr_partner_cta: {
    label: "Main site · Become a partner",
    fields: [
      ...crCopy,
      crButton,
      { key: "note", label: "Note", kind: "text", max: 120 },
      { key: "image", label: "Background image", kind: "media" },
    ],
    defaults: {},
  },
  cr_page_hero: {
    label: "Main site · Page title",
    fields: [
      ...crCopy,
      crCrumb,
      { key: "size", label: "Size", kind: "enum", options: ["compact", "large"] },
    ],
    defaults: { heading: "Page title", size: "compact" },
  },
  cr_partner_directory: {
    label: "Main site · Partner directory",
    fields: [],
    defaults: {},
  },
  cr_offer_list: { label: "Main site · All offers", fields: [], defaults: {} },
  cr_membership_hero: {
    label: "Main site · Membership title",
    fields: [...crCopy, crCrumb],
    defaults: {},
  },
  cr_plans: {
    label: "Main site · Membership plans",
    fields: [
      crButton,
      { key: "label", label: "Privileges title", kind: "text", max: 60 },
      { key: "note", label: "Note", kind: "text", max: 200 },
    ],
    defaults: {},
  },
  cr_faq: {
    label: "Main site · Questions",
    fields: [
      ...crCopy,
      {
        key: "items",
        label: "Questions (empty: main site questions)",
        kind: "list",
        min: 0,
        max: 30,
        of: [
          { key: "question", label: "Question", kind: "text", max: 200, required: true },
          {
            key: "answer",
            label: "Answer",
            kind: "text",
            max: 1500,
            required: true,
            multiline: true,
          },
        ],
      },
    ],
    defaults: {},
  },
  cr_button: {
    label: "Main site · Button",
    fields: [
      { key: "button", label: "Button", kind: "link", required: true },
      { key: "note", label: "Note", kind: "text", max: 300, multiline: true },
    ],
    defaults: { button: { label: "See membership", href: "/" } },
  },
};

const SPEC: Record<BlockType, BlockSpec> = {
  hero: {
    label: "Hero banner",
    fields: [
      { key: "heading", label: "Heading", kind: "text", max: 150, required: true },
      { key: "subheading", label: "Subheading", kind: "text", max: 400, multiline: true },
      { key: "image", label: "Background image", kind: "media" },
      { key: "primary_cta", label: "Main button", kind: "link" },
      { key: "secondary_cta", label: "Second button", kind: "link" },
      { key: "size", label: "Size", kind: "enum", options: ["full", "compact"] },
      { key: "align", label: "Alignment", kind: "enum", options: ["left", "center"] },
    ],
    defaults: { heading: "New section", size: "compact", align: "left" },
  },
  rich_text: {
    label: "Text",
    fields: [heading, { key: "content", label: "Text", kind: "nodes" }],
    defaults: { content: [{ type: "paragraph", text: "Write here." }] },
  },
  image: {
    label: "Image",
    fields: [
      { key: "image", label: "Image", kind: "media", required: true },
      { key: "caption", label: "Caption", kind: "text", max: 200 },
      { key: "width", label: "Width", kind: "enum", options: ["contained", "full"] },
    ],
    defaults: { width: "contained" },
  },
  image_text: {
    label: "Image and text",
    fields: [
      heading,
      { key: "text", label: "Text", kind: "text", max: 3000, multiline: true },
      { key: "image", label: "Image", kind: "media", required: true },
      { key: "image_side", label: "Image side", kind: "enum", options: ["left", "right"] },
      { key: "cta", label: "Button", kind: "link" },
    ],
    defaults: { image_side: "left" },
  },
  feature_cards: {
    label: "Feature cards",
    fields: [
      heading,
      intro,
      {
        key: "items",
        label: "Cards",
        kind: "list",
        min: 1,
        max: 12,
        of: [
          { key: "title", label: "Title", kind: "text", max: 80, required: true },
          { key: "text", label: "Text", kind: "text", max: 400, multiline: true },
          { key: "icon", label: "Icon", kind: "icon" },
        ],
      },
    ],
    defaults: { items: [{ title: "Benefit", icon: "star" }] },
  },
  partner_grid: {
    label: "Partners",
    fields: catalogue,
    defaults: { heading: "Our partners", mode: "featured", limit: 8 },
  },
  offer_grid: {
    label: "Offers",
    fields: catalogue,
    defaults: { heading: "Member offers", mode: "featured", limit: 6 },
  },
  membership_plans: {
    label: "Membership plans",
    fields: [
      heading,
      intro,
      { key: "show_eligibility", label: "Show what applicants need", kind: "bool" },
      { key: "show_register", label: "Show the apply button", kind: "bool" },
    ],
    defaults: { heading: "Membership", show_eligibility: true, show_register: true },
  },
  cta: {
    label: "Call to action",
    fields: [
      { key: "heading", label: "Heading", kind: "text", max: 150, required: true },
      { key: "text", label: "Text", kind: "text", max: 500, multiline: true },
      { key: "button", label: "Button", kind: "link", required: true },
      { key: "style", label: "Style", kind: "enum", options: ["primary", "secondary", "outline"] },
    ],
    defaults: {
      heading: "Ready to join?",
      button: { label: "Apply now", href: "/" },
      style: "primary",
    },
  },
  stats: {
    label: "Figures",
    fields: [
      heading,
      {
        key: "items",
        label: "Figures",
        kind: "list",
        min: 1,
        max: 6,
        of: [
          { key: "value", label: "Value", kind: "text", max: 20, required: true },
          { key: "label", label: "Label", kind: "text", max: 60, required: true },
        ],
      },
    ],
    defaults: { items: [{ value: "100+", label: "Partners" }] },
  },
  testimonials: {
    label: "Testimonials",
    fields: [
      heading,
      {
        key: "items",
        label: "Quotes",
        kind: "list",
        min: 1,
        max: 9,
        of: [
          { key: "quote", label: "Quote", kind: "text", max: 600, required: true, multiline: true },
          { key: "name", label: "Name", kind: "text", max: 80, required: true },
          { key: "role", label: "Role", kind: "text", max: 80 },
        ],
      },
    ],
    defaults: { items: [{ quote: "A great programme.", name: "A member" }] },
  },
  contact: {
    label: "Contact details",
    fields: [
      heading,
      { key: "text", label: "Text", kind: "text", max: 500, multiline: true },
      { key: "show_email", label: "Show email", kind: "bool" },
      { key: "show_phone", label: "Show phone", kind: "bool" },
      { key: "show_address", label: "Show address", kind: "bool" },
    ],
    defaults: { heading: "Contact us", show_email: true, show_phone: true, show_address: true },
  },
  faq: {
    label: "Questions and answers",
    fields: [
      heading,
      {
        key: "items",
        label: "Questions",
        kind: "list",
        min: 1,
        max: 30,
        of: [
          { key: "question", label: "Question", kind: "text", max: 200, required: true },
          {
            key: "answer",
            label: "Answer",
            kind: "text",
            max: 1500,
            required: true,
            multiline: true,
          },
        ],
      },
    ],
    defaults: {
      heading: "Questions",
      items: [{ question: "How do I join?", answer: "Apply online." }],
    },
  },
  spacer: {
    label: "Spacer",
    fields: [{ key: "size", label: "Size", kind: "enum", options: ["sm", "md", "lg"] }],
    defaults: { size: "md" },
  },
  ...MAIN_SITE_SPEC,
};

const newId = () =>
  `b-${Math.random().toString(36).slice(2, 10)}${Date.now().toString(36).slice(-4)}`;

/** Drops empty optional values (the API treats them as absent) and half-filled links. */
function clean(value: unknown): unknown {
  if (Array.isArray(value)) return value.map(clean).filter((v) => v !== undefined && v !== "");
  if (value && typeof value === "object") {
    const record = value as Record<string, unknown>;
    if ("label" in record && "href" in record && !record.label && !record.href) return undefined;
    const out: Record<string, unknown> = {};
    for (const [k, v] of Object.entries(record)) {
      const c = clean(v);
      if (c !== undefined && c !== null && c !== "") out[k] = c;
    }
    return out;
  }
  return value;
}

export function PageEditorView() {
  const session = useAdminSession();
  const { organization: id, rest } = useOrganizationAddress();
  const pageId = decodeURIComponent(rest[1] ?? "");
  const [page, setPage] = useState<PageDetail | null>(null);
  const [preview, setPreview] = useState<Preview | null>(null);
  const [media, setMedia] = useState<Record<string, SiteImage>>({});
  const [blocks, setBlocks] = useState<Block[]>([]);
  const [selected, setSelected] = useState(0);
  const [dirty, setDirty] = useState(false);
  const [loadError, setLoadError] = useState("");
  const action = useAction();
  const edit = can(session, "organization-pages.update");

  useEffect(() => {
    if (!id || !pageId) return;
    let live = true;
    (async () => {
      const detail = await adminApi.get<{ data: PageDetail }>(orgPath(id, `/pages/${pageId}`));
      const shell = await adminApi.get<{ data: Preview }>(
        orgPath(id, `/website/preview?page=${detail.data.slug}`),
      );
      if (!live) return;
      setPage(detail.data);
      setBlocks(detail.data.blocks);
      setPreview(shell.data);
      setMedia(shell.data.page.media);
    })().catch((cause: unknown) => live && setLoadError(describe(cause)));
    return () => {
      live = false;
    };
  }, [id, pageId]);

  useEffect(() => {
    if (!dirty) return;
    const warn = (e: BeforeUnloadEvent) => e.preventDefault();
    window.addEventListener("beforeunload", warn);
    return () => window.removeEventListener("beforeunload", warn);
  }, [dirty]);

  const types = useMemo(
    () => (page?.block_types ?? []).filter((t): t is BlockType => t in SPEC),
    [page],
  );

  if (loadError)
    return (
      <section>
        <BackLink href={`/organizations/${id}`}>Organization</BackLink>
        <Alert>{loadError}</Alert>
      </section>
    );
  if (!page || !preview) return <Spinner label="Loading page…" />;

  const change = (next: Block[]) => {
    setBlocks(next);
    setDirty(true);
  };
  const setPageField = (patch: Partial<PageDetail>) => {
    setPage({ ...page, ...patch });
    setDirty(true);
  };
  const updateProps = (index: number, props: Record<string, unknown>) =>
    change(blocks.map((b, i) => (i === index ? ({ ...b, props } as Block) : b)));
  const move = (index: number, by: -1 | 1) => {
    const next = [...blocks];
    const [b] = next.splice(index, 1);
    next.splice(index + by, 0, b);
    change(next);
    setSelected(index + by);
  };

  async function save(publish: boolean) {
    if (!page) return;
    try {
      const saved = await action.run(
        async () => {
          const result = await adminApi.put<{ data: PageDetail }>(
            orgPath(id, `/pages/${page.id}`),
            {
              lock_version: page.lock_version,
              title: page.title,
              slug: page.template === "home" ? undefined : page.slug,
              seo_title: page.seo_title || null,
              meta_description: page.meta_description || null,
              og_image: page.og_image?.id ?? null,
              is_visible: page.is_visible,
              blocks: blocks.map((b) => ({ id: b.id, type: b.type, props: clean(b.props) ?? {} })),
            },
          );
          if (publish) await adminApi.post(orgPath(id, `/pages/${page.id}/publish`));
          return result;
        },
        publish ? "Saved and published." : "Draft saved. Publish to make it live.",
      );
      if (saved) {
        const fresh = publish
          ? (await adminApi.get<{ data: PageDetail }>(orgPath(id, `/pages/${page.id}`))).data
          : saved.data;
        setPage(fresh);
        setBlocks(fresh.blocks);
        setDirty(false);
      }
    } catch (cause) {
      action.setError(describe(cause));
    }
  }

  const conflict = action.error.includes("Someone else saved");
  const block = blocks[selected];

  return (
    <section>
      <BackLink href={`/organizations/${id}`}>{preview.site.organization.name}</BackLink>
      <PageHeader
        title={page.title}
        description={
          <span className="flex flex-wrap items-center gap-2">
            <StatusBadge status={page.status} />
            {(page.has_unpublished_changes || dirty) && (
              <StatusBadge status={dirty ? "unsaved" : "changes not published"} tone="warn" />
            )}
            <span className="num">{page.path}</span>
          </span>
        }
        actions={
          <>
            <LinkButton variant="ghost" href={`/organizations/${id}/preview/${page.slug}`}>
              <Eye className="size-4" aria-hidden /> Full preview
            </LinkButton>
            {edit && (
              <Button variant="secondary" loading={action.busy} onClick={() => save(false)}>
                Save draft
              </Button>
            )}
            {edit && can(session, "organization-pages.publish") && (
              <Button loading={action.busy} onClick={() => save(true)}>
                Save and publish
              </Button>
            )}
          </>
        }
      />
      {action.error && (
        <Alert className="mb-3">
          {action.error}
          {conflict && " Copy any text you need, then reload this page."}
        </Alert>
      )}
      {action.success && (
        <Alert tone="ok" className="mb-3">
          {action.success}
        </Alert>
      )}

      <div className="grid gap-4 xl:grid-cols-[360px_minmax(0,1fr)]">
        <div className="space-y-4">
          <Card>
            <fieldset disabled={!edit} className="space-y-3">
              <Field
                label="Title"
                required
                maxLength={150}
                value={page.title}
                onChange={(e) => setPageField({ title: e.target.value })}
              />
              {page.template !== "home" && (
                <Field
                  label="Address"
                  pattern="[a-z0-9]+(-[a-z0-9]+)*"
                  maxLength={60}
                  value={page.slug}
                  onChange={(e) => setPageField({ slug: e.target.value.toLowerCase() })}
                />
              )}
              <Field
                label="SEO title"
                maxLength={150}
                value={page.seo_title ?? ""}
                onChange={(e) => setPageField({ seo_title: e.target.value })}
              />
              <TextareaField
                label="Meta description"
                rows={2}
                maxLength={320}
                value={page.meta_description ?? ""}
                onChange={(e) => setPageField({ meta_description: e.target.value })}
              />
              <MediaPicker
                id={id}
                label="Social sharing image"
                value={page.og_image?.id ?? null}
                preview={page.og_image}
                onChange={(m) => setPageField({ og_image: m })}
              />
              {page.template !== "home" && (
                <CheckField
                  label="Visible"
                  description="Hidden pages are not listed in menus or the sitemap."
                  checked={page.is_visible}
                  onChange={(e) => setPageField({ is_visible: e.target.checked })}
                />
              )}
            </fieldset>
          </Card>
          <Card>
            <h3 className="eyebrow mb-2">Blocks</h3>
            <ol className="space-y-1">
              {blocks.map((b, i) => (
                <li key={b.id}>
                  <button
                    type="button"
                    onClick={() => setSelected(i)}
                    aria-current={i === selected}
                    className={`flex w-full items-center justify-between gap-2 rounded-lg border px-2.5 py-2 text-left text-[13px] ${
                      i === selected
                        ? "border-[var(--ac-line)] bg-[var(--ac-dim)] text-[var(--ac-bright)]"
                        : "border-[var(--line-soft)] hover:bg-[var(--bg-2)]"
                    }`}
                  >
                    <span className="truncate">
                      {SPEC[b.type]?.label ?? b.type}
                      {"heading" in b.props &&
                        typeof b.props.heading === "string" &&
                        b.props.heading && (
                          <span className="block truncate text-[11.5px] text-[var(--tx-2)]">
                            {b.props.heading}
                          </span>
                        )}
                    </span>
                  </button>
                </li>
              ))}
            </ol>
            {edit && (
              <SelectField
                label="Add a block"
                value=""
                onChange={(e) => {
                  const type = e.target.value as BlockType;
                  if (!type) return;
                  const next = [...blocks];
                  next.splice(selected + 1, 0, {
                    id: newId(),
                    type,
                    props: structuredClone(SPEC[type].defaults),
                  } as Block);
                  change(next);
                  setSelected(Math.min(selected + 1, next.length - 1));
                }}
                disabled={blocks.length >= 40}
              >
                <option value="">Choose a block type…</option>
                {types.map((t) => (
                  <option key={t} value={t}>
                    {SPEC[t].label}
                  </option>
                ))}
              </SelectField>
            )}
          </Card>
          {block && edit && (
            <Card>
              <div className="mb-3 flex items-center justify-between gap-2">
                <h3 className="eyebrow">{SPEC[block.type]?.label}</h3>
                <span className="flex">
                  <Button
                    size="sm"
                    variant="ghost"
                    aria-label="Move block up"
                    disabled={selected === 0}
                    onClick={() => move(selected, -1)}
                  >
                    <ArrowUp className="size-3.5" aria-hidden />
                  </Button>
                  <Button
                    size="sm"
                    variant="ghost"
                    aria-label="Move block down"
                    disabled={selected === blocks.length - 1}
                    onClick={() => move(selected, 1)}
                  >
                    <ArrowDown className="size-3.5" aria-hidden />
                  </Button>
                  <Button
                    size="sm"
                    variant="ghost"
                    aria-label="Duplicate block"
                    disabled={blocks.length >= 40}
                    onClick={() => {
                      const next = [...blocks];
                      next.splice(selected + 1, 0, { ...structuredClone(block), id: newId() });
                      change(next);
                    }}
                  >
                    <Copy className="size-3.5" aria-hidden />
                  </Button>
                  <Button
                    size="sm"
                    variant="ghost"
                    aria-label="Delete block"
                    onClick={() => {
                      change(blocks.filter((_, i) => i !== selected));
                      setSelected(Math.max(0, selected - 1));
                    }}
                  >
                    <Trash2 className="size-3.5" aria-hidden />
                  </Button>
                </span>
              </div>
              <FieldsEditor
                orgId={id}
                fields={SPEC[block.type]?.fields ?? []}
                value={block.props as Record<string, unknown>}
                icons={page.icons}
                media={media}
                onMedia={(m) => setMedia((current) => ({ ...current, [m.id]: m }))}
                onChange={(props) => updateProps(selected, props)}
              />
            </Card>
          )}
        </div>
        <div className="xl:sticky xl:top-4 xl:self-start">
          <p className="eyebrow mb-2">Preview (draft){dirty ? " · unsaved changes" : ""}</p>
          <div
            className={`${orgFontVariables} max-h-[82vh] overflow-auto rounded-2xl border border-[var(--line)]`}
          >
            <SiteShell site={preview.site}>
              <Blocks
                blocks={blocks}
                ctx={{
                  site: preview.site,
                  media,
                  membership: preview.membership,
                  preview: true,
                  path: preview.page.path,
                }}
              />
            </SiteShell>
          </div>
        </div>
      </div>
    </section>
  );
}

function FieldsEditor({
  orgId,
  fields,
  value,
  icons,
  media,
  onMedia,
  onChange,
}: {
  orgId: string;
  fields: FieldSpec[];
  value: Record<string, unknown>;
  icons: string[];
  media: Record<string, SiteImage>;
  onMedia: (m: SiteImage) => void;
  onChange: (value: Record<string, unknown>) => void;
}) {
  const set = (key: string, v: unknown) => onChange({ ...value, [key]: v });
  return (
    <div className="space-y-3">
      {fields.map((f) => {
        const v = value[f.key];
        const label = f.kind !== "bool" && "required" in f && f.required ? `${f.label} *` : f.label;
        switch (f.kind) {
          case "text":
            return f.multiline ? (
              <TextareaField
                key={f.key}
                label={label}
                rows={3}
                maxLength={f.max}
                value={(v as string) ?? ""}
                onChange={(e) => set(f.key, e.target.value)}
              />
            ) : (
              <Field
                key={f.key}
                label={label}
                maxLength={f.max}
                value={(v as string) ?? ""}
                onChange={(e) => set(f.key, e.target.value)}
              />
            );
          case "enum":
            return (
              <SelectField
                key={f.key}
                label={label}
                value={(v as string) ?? f.options[0]}
                onChange={(e) => set(f.key, e.target.value)}
              >
                {f.options.map((o) => (
                  <option key={o} value={o}>
                    {o}
                  </option>
                ))}
              </SelectField>
            );
          case "icon":
            return (
              <SelectField
                key={f.key}
                label={label}
                value={(v as string) ?? ""}
                onChange={(e) => set(f.key, e.target.value || null)}
              >
                <option value="">Default</option>
                {icons.map((o) => (
                  <option key={o} value={o}>
                    {o}
                  </option>
                ))}
              </SelectField>
            );
          case "bool":
            return (
              <CheckField
                key={f.key}
                label={label}
                checked={v === true}
                onChange={(e) => set(f.key, e.target.checked)}
              />
            );
          case "int":
            return (
              <Field
                key={f.key}
                label={label}
                type="number"
                min={f.min}
                max={f.max}
                value={(v as number) ?? ""}
                onChange={(e) =>
                  set(f.key, e.target.value === "" ? null : Math.round(Number(e.target.value)))
                }
              />
            );
          case "media":
            return (
              <MediaPicker
                key={f.key}
                id={orgId}
                label={label}
                value={(v as string) ?? null}
                preview={v ? media[v as string] : null}
                onChange={(m) => {
                  if (m)
                    onMedia({ id: m.id, url: m.url, alt: m.alt, width: m.width, height: m.height });
                  set(f.key, m?.id ?? null);
                }}
              />
            );
          case "link": {
            const link = (v as { label?: string; href?: string } | null) ?? {};
            return (
              <div key={f.key} className="grid grid-cols-2 gap-2">
                <Field
                  label={`${label}: text`}
                  maxLength={40}
                  value={link.label ?? ""}
                  onChange={(e) => set(f.key, { ...link, label: e.target.value })}
                />
                <Field
                  label="Address"
                  maxLength={500}
                  placeholder="/page or https://…"
                  value={link.href ?? ""}
                  onChange={(e) => set(f.key, { ...link, href: e.target.value })}
                />
              </div>
            );
          }
          case "nodes":
            return (
              <NodesEditor
                key={f.key}
                label={label}
                value={(v as Extract<Block, { type: "rich_text" }>["props"]["content"]) ?? []}
                onChange={(n) => set(f.key, n)}
              />
            );
          case "list": {
            const items = (v as Record<string, unknown>[]) ?? [];
            return (
              <div key={f.key} className="space-y-2">
                <span className="block text-[11.5px] font-semibold uppercase tracking-[0.06em] text-[var(--tx-2)]">
                  {label}
                </span>
                {items.map((item, i) => (
                  <div key={i} className="rounded-lg border border-[var(--line-soft)] p-2.5">
                    <FieldsEditor
                      orgId={orgId}
                      fields={f.of}
                      value={item}
                      icons={icons}
                      media={media}
                      onMedia={onMedia}
                      onChange={(next) =>
                        set(
                          f.key,
                          items.map((x, j) => (j === i ? next : x)),
                        )
                      }
                    />
                    <Button
                      type="button"
                      size="sm"
                      variant="ghost"
                      className="mt-1"
                      disabled={items.length <= f.min}
                      onClick={() =>
                        set(
                          f.key,
                          items.filter((_, j) => j !== i),
                        )
                      }
                    >
                      <Trash2 className="size-3.5" aria-hidden /> Remove
                    </Button>
                  </div>
                ))}
                <Button
                  type="button"
                  size="sm"
                  variant="secondary"
                  disabled={items.length >= f.max}
                  onClick={() => set(f.key, [...items, {}])}
                >
                  <Plus className="size-3.5" aria-hidden /> Add
                </Button>
              </div>
            );
          }
        }
      })}
    </div>
  );
}

type Node = Extract<Block, { type: "rich_text" }>["props"]["content"][number];

function NodesEditor({
  label,
  value,
  onChange,
}: {
  label: string;
  value: Node[];
  onChange: (nodes: Node[]) => void;
}) {
  return (
    <div className="space-y-2">
      <span className="block text-[11.5px] font-semibold uppercase tracking-[0.06em] text-[var(--tx-2)]">
        {label}
      </span>
      {value.map((node, i) => (
        <div key={i} className="space-y-1.5 rounded-lg border border-[var(--line-soft)] p-2.5">
          <SelectField
            label="Kind"
            value={node.type}
            onChange={(e) => {
              const type = e.target.value as Node["type"];
              const text = node.type === "list" ? node.items.join("\n") : node.text;
              onChange(
                value.map((x, j) =>
                  j !== i
                    ? x
                    : type === "list"
                      ? { type, items: text.split("\n").filter(Boolean) }
                      : { type, text },
                ),
              );
            }}
          >
            <option value="paragraph">Paragraph</option>
            <option value="heading">Subheading</option>
            <option value="quote">Quote</option>
            <option value="list">Bulleted list (one item per line)</option>
          </SelectField>
          <TextareaField
            label="Text"
            rows={node.type === "heading" ? 1 : 3}
            value={node.type === "list" ? node.items.join("\n") : node.text}
            onChange={(e) =>
              onChange(
                value.map((x, j) =>
                  j !== i
                    ? x
                    : node.type === "list"
                      ? { type: "list", items: e.target.value.split("\n") }
                      : { type: node.type, text: e.target.value },
                ),
              )
            }
          />
          <Button
            type="button"
            size="sm"
            variant="ghost"
            onClick={() => onChange(value.filter((_, j) => j !== i))}
          >
            <Trash2 className="size-3.5" aria-hidden /> Remove
          </Button>
        </div>
      ))}
      <Button
        type="button"
        size="sm"
        variant="secondary"
        disabled={value.length >= 60}
        onClick={() => onChange([...value, { type: "paragraph", text: "" }])}
      >
        <Plus className="size-3.5" aria-hidden /> Add paragraph
      </Button>
    </div>
  );
}
