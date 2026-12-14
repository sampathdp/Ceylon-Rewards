"use client";

import { useState, type CSSProperties, type FormEvent, type ReactNode } from "react";
import Image from "next/image";
import {
  Award,
  Building2,
  Check,
  Clock,
  CreditCard,
  Gift,
  Heart,
  Mail,
  MapPin,
  Percent,
  Phone,
  Search,
  Shield,
  Sparkles,
  Star,
  Tag,
  Users,
  type LucideIcon,
} from "lucide-react";
import { useApi } from "@/lib/api/use-api";
import { getSiteOffers, getSitePartners } from "@/lib/org-site/api";
import { SiteLinksProvider } from "@/components/site-pages/SiteLinks";
import { MainSiteBlockView, isMainSiteBlock } from "./MainSiteBlocks";
import type {
  Block,
  RichNode,
  Site,
  SiteImage,
  SiteLink,
  SiteMembership,
} from "@/lib/org-site/types";

/**
 * Renders an organization page's structured blocks. Every text value is rendered as React text
 * (escaped); there is no HTML input anywhere, and links pass a second safety check here even
 * though the API already validated them.
 */

export type BlockContext = {
  site: Site;
  media: Record<string, SiteImage>;
  membership: SiteMembership | null;
  /** Admin preview of an unpublished site: catalogue blocks show a placeholder instead of loading. */
  preview: boolean;
  /** Address of the page being shown, e.g. /acme/partners. */
  path?: string;
};

const ICONS: Record<string, LucideIcon> = {
  star: Star,
  gift: Gift,
  card: CreditCard,
  shield: Shield,
  check: Check,
  sparkles: Sparkles,
  users: Users,
  map: MapPin,
  tag: Tag,
  phone: Phone,
  mail: Mail,
  heart: Heart,
  clock: Clock,
  award: Award,
  building: Building2,
  percent: Percent,
};

const SAFE_HREF =
  /^(https?:\/\/[^\s]+|mailto:[^\s]+|tel:\+?[0-9()-]+|#[A-Za-z0-9_-]*|\/(?![/\\])[^\s]*)$/i;

export function safeHref(href: string | null | undefined): string | null {
  return typeof href === "string" && SAFE_HREF.test(href) ? href : null;
}

const container = "mx-auto w-full max-w-[var(--org-container)] px-5 sm:px-8";
const heading =
  "font-[family-name:var(--org-heading-font)] [font-weight:var(--org-heading-weight)] text-[var(--org-text)]";

/** Heading size from the theme's modular scale: level 1 = base × scale³, level 3 = base × scale. */
function h2Style(level = 2): CSSProperties {
  const factors = Array.from({ length: 4 - level }, () => "var(--org-heading-scale)").join(" * ");
  return { fontSize: `calc(var(--org-base-size) * ${factors || "1"})` };
}

export function ButtonLink({
  link,
  variant = "primary",
}: {
  link: SiteLink;
  variant?: "primary" | "secondary" | "outline";
}) {
  const href = safeHref(link.href);
  const styles = {
    primary: "bg-[var(--org-button)] text-[var(--org-on-button)] border-transparent",
    secondary: "bg-[var(--org-secondary)] text-[var(--org-on-secondary)] border-transparent",
    outline: "bg-transparent text-current border-current",
  }[variant];
  const className = `org-button inline-flex min-h-11 items-center justify-center border-2 px-5 text-sm font-semibold transition hover:opacity-90 ${styles}`;
  if (!href) return <span className={className}>{link.label}</span>;
  const external = /^https?:/i.test(href);
  return (
    <a
      href={href}
      className={className}
      {...(external ? { target: "_blank", rel: "noopener noreferrer" } : {})}
    >
      {link.label}
    </a>
  );
}

function Picture({
  media,
  id,
  className,
  priority = false,
}: {
  media: Record<string, SiteImage>;
  id: string | null | undefined;
  className: string;
  priority?: boolean;
}) {
  const image = id ? media[id] : undefined;
  if (!image?.url) return null;
  return (
    <Image
      src={image.url}
      alt={image.alt ?? ""}
      width={image.width ?? 1600}
      height={image.height ?? 1000}
      sizes="(max-width: 768px) 100vw, 1200px"
      unoptimized
      priority={priority}
      className={className}
    />
  );
}

function Section({
  children,
  tone = "bg",
  id,
}: {
  children: ReactNode;
  tone?: "bg" | "surface";
  id?: string;
}) {
  return (
    <section
      id={id}
      className={`py-14 sm:py-20 ${tone === "surface" ? "bg-[var(--org-surface)]" : "bg-[var(--org-bg)]"}`}
    >
      <div className={container}>{children}</div>
    </section>
  );
}

function Intro({ title, text }: { title?: string | null; text?: string | null }) {
  if (!title && !text) return null;
  return (
    <div className="mb-8 max-w-2xl">
      {title && (
        <h2 className={heading} style={h2Style(2)}>
          {title}
        </h2>
      )}
      {text && <p className="mt-3 leading-7 text-[var(--org-muted)]">{text}</p>}
    </div>
  );
}

function Rich({ nodes }: { nodes: RichNode[] }) {
  return (
    <div className="space-y-4 leading-7">
      {nodes.map((node, i) => {
        if (node.type === "list")
          return (
            <ul key={i} className="list-disc space-y-1 pl-6">
              {node.items.map((item, j) => (
                <li key={j}>{item}</li>
              ))}
            </ul>
          );
        if (node.type === "heading")
          return (
            <h3 key={i} className={heading} style={h2Style(3)}>
              {node.text}
            </h3>
          );
        if (node.type === "quote")
          return (
            <blockquote
              key={i}
              className="border-l-4 border-[var(--org-accent)] pl-4 italic text-[var(--org-muted)]"
            >
              {node.text}
            </blockquote>
          );
        return (
          <p key={i} className="whitespace-pre-line">
            {node.text}
          </p>
        );
      })}
    </div>
  );
}

function PreviewNote({ children }: { children: ReactNode }) {
  return (
    <div className="org-card rounded-[var(--org-radius)] border border-dashed border-[var(--org-muted)] p-6 text-center text-sm text-[var(--org-muted)]">
      {children}
    </div>
  );
}

function CatalogueSearch({ onSearch }: { onSearch: (q: string) => void }) {
  const [value, setValue] = useState("");
  return (
    <form
      role="search"
      className="mb-6 flex max-w-md gap-2"
      onSubmit={(e: FormEvent) => {
        e.preventDefault();
        onSearch(value.trim());
      }}
    >
      <input
        type="search"
        value={value}
        maxLength={100}
        onChange={(e) => setValue(e.target.value)}
        placeholder="Search"
        aria-label="Search"
        className="min-h-11 flex-1 rounded-[var(--org-radius)] border border-[var(--org-muted)]/40 bg-[var(--org-bg)] px-3"
      />
      <button
        type="submit"
        className="org-button inline-flex min-h-11 items-center gap-2 bg-[var(--org-button)] px-4 text-sm font-semibold text-[var(--org-on-button)]"
      >
        <Search className="size-4" aria-hidden /> Search
      </button>
    </form>
  );
}

function PartnerGrid({
  block,
  ctx,
}: {
  block: Extract<Block, { type: "partner_grid" }>;
  ctx: BlockContext;
}) {
  const [q, setQ] = useState("");
  const slug = ctx.site.organization.slug;
  const { mode = "featured", limit = 8, show_search } = block.props;
  const result = useApi(
    () =>
      ctx.preview
        ? Promise.resolve(null)
        : getSitePartners(slug, { featured: mode === "featured", perPage: limit, q }),
    `org-partners:${slug}:${mode}:${limit}:${q}:${ctx.preview}`,
  );
  return (
    <Section tone="surface">
      <Intro title={block.props.heading} text={block.props.intro} />
      {ctx.preview ? (
        <PreviewNote>
          Partners assigned to this organization appear here once published.
        </PreviewNote>
      ) : (
        <>
          {show_search && <CatalogueSearch onSearch={setQ} />}
          {result.loading && <p className="text-[var(--org-muted)]">Loading partners…</p>}
          {result.failed && (
            <p className="text-[var(--org-muted)]">Partners could not be loaded.</p>
          )}
          {result.data && result.data.data.length === 0 && (
            <p className="text-[var(--org-muted)]">No partners to show yet.</p>
          )}
          <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            {result.data?.data.map((p) => (
              <li key={p.id}>
                <a
                  href={`/partners/${encodeURIComponent(p.slug)}`}
                  className="org-card flex h-full flex-col gap-3 rounded-[var(--org-radius)] bg-[var(--org-bg)] p-5 transition hover:-translate-y-0.5"
                >
                  {p.logo?.url ? (
                    <Image
                      src={p.logo.url}
                      alt=""
                      width={56}
                      height={56}
                      unoptimized
                      className="size-14 rounded-[calc(var(--org-radius)/2)] object-cover"
                    />
                  ) : (
                    <span className="grid size-14 place-items-center rounded-[calc(var(--org-radius)/2)] bg-[var(--org-primary)] text-lg font-bold text-[var(--org-on-primary)]">
                      {p.name.charAt(0)}
                    </span>
                  )}
                  <span className="font-semibold">{p.name}</span>
                  {p.discounts?.[0] && (
                    <span className="text-sm text-[var(--org-muted)]">{p.discounts[0].title}</span>
                  )}
                </a>
              </li>
            ))}
          </ul>
        </>
      )}
    </Section>
  );
}

function OfferGrid({
  block,
  ctx,
}: {
  block: Extract<Block, { type: "offer_grid" }>;
  ctx: BlockContext;
}) {
  const [q, setQ] = useState("");
  const slug = ctx.site.organization.slug;
  const { mode = "featured", limit = 6, show_search } = block.props;
  const result = useApi(
    () =>
      ctx.preview
        ? Promise.resolve(null)
        : getSiteOffers(slug, { featured: mode === "featured", perPage: limit, q }),
    `org-offers:${slug}:${mode}:${limit}:${q}:${ctx.preview}`,
  );
  return (
    <Section>
      <Intro title={block.props.heading} text={block.props.intro} />
      {ctx.preview ? (
        <PreviewNote>Offers assigned to this organization appear here once published.</PreviewNote>
      ) : (
        <>
          {show_search && <CatalogueSearch onSearch={setQ} />}
          {result.loading && <p className="text-[var(--org-muted)]">Loading offers…</p>}
          {result.failed && <p className="text-[var(--org-muted)]">Offers could not be loaded.</p>}
          {result.data && result.data.data.length === 0 && (
            <p className="text-[var(--org-muted)]">No offers to show yet.</p>
          )}
          <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {result.data?.data.map((o) => (
              <li
                key={o.id}
                className="org-card flex flex-col gap-2 rounded-[var(--org-radius)] bg-[var(--org-surface)] p-5"
              >
                {o.partner && (
                  <span className="text-xs font-semibold uppercase tracking-wide text-[var(--org-accent)]">
                    {o.partner.name}
                  </span>
                )}
                <span className="text-lg font-semibold">{o.title}</span>
                {o.summary && <span className="text-sm text-[var(--org-muted)]">{o.summary}</span>}
                {o.partner && (
                  <a
                    href={`/partners/${encodeURIComponent(o.partner.slug)}`}
                    className="mt-auto pt-2 text-sm font-semibold text-[var(--org-link)] hover:underline"
                  >
                    View partner →
                  </a>
                )}
              </li>
            ))}
          </ul>
        </>
      )}
    </Section>
  );
}

function money(amount: number, currency: string): string {
  try {
    return new Intl.NumberFormat("en-LK", { style: "currency", currency }).format(amount / 100);
  } catch {
    return `${currency} ${(amount / 100).toFixed(2)}`;
  }
}

function MembershipPlans({
  block,
  ctx,
}: {
  block: Extract<Block, { type: "membership_plans" }>;
  ctx: BlockContext;
}) {
  const m = ctx.membership;
  const { show_eligibility = true, show_register = true } = block.props;
  return (
    <Section tone="surface" id="membership">
      <Intro title={block.props.heading} text={block.props.intro} />
      {!m && <p className="text-[var(--org-muted)]">Membership details are loading…</p>}
      {m && m.plans.length === 0 && (
        <p className="text-[var(--org-muted)]">Membership plans will be announced soon.</p>
      )}
      {m && m.plans.length > 0 && (
        <ul className="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
          {m.plans.map((plan) => (
            <li
              key={plan.id}
              className="org-card flex flex-col gap-3 rounded-[var(--org-radius)] bg-[var(--org-bg)] p-6"
            >
              <span className={`${heading} text-xl`}>{plan.name}</span>
              <span className="text-2xl font-bold text-[var(--org-emphasis)]">
                {plan.price.amount === 0 ? "Free" : money(plan.price.amount, plan.price.currency)}
                <span className="ml-1 text-sm font-normal text-[var(--org-muted)]">
                  / {plan.duration_months} months
                </span>
              </span>
              {plan.description && (
                <p className="text-sm text-[var(--org-muted)]">{plan.description}</p>
              )}
              {plan.benefits.length > 0 && (
                <ul className="space-y-1.5 text-sm">
                  {plan.benefits.map((b, i) => (
                    <li key={i} className="flex gap-2">
                      <Check
                        className="mt-0.5 size-4 shrink-0 text-[var(--org-accent)]"
                        aria-hidden
                      />
                      {b}
                    </li>
                  ))}
                </ul>
              )}
            </li>
          ))}
        </ul>
      )}
      {m && show_eligibility && m.eligibility.length > 0 && (
        <div className="mt-8">
          <h3 className="font-semibold">To apply you will need</h3>
          <ul className="mt-2 list-disc pl-6 text-sm text-[var(--org-muted)]">
            {m.eligibility.map((f) => (
              <li key={f.label}>
                {f.label}
                {f.required ? "" : " (optional)"}
              </li>
            ))}
          </ul>
        </div>
      )}
      {m && show_register && (
        <div className="mt-8">
          {m.registration_open ? (
            <ButtonLink link={{ label: "Apply for membership", href: m.register_path }} />
          ) : (
            <p className="text-sm text-[var(--org-muted)]">Applications are currently closed.</p>
          )}
        </div>
      )}
    </Section>
  );
}

export function BlockView({
  block,
  ctx,
  first,
}: {
  block: Block;
  ctx: BlockContext;
  first: boolean;
}) {
  switch (block.type) {
    case "hero": {
      const p = block.props;
      const image = p.image ? ctx.media[p.image] : undefined;
      const full = p.size !== "compact";
      const center = p.align === "center";
      return (
        <section
          className={`relative overflow-hidden bg-[var(--org-primary)] text-[var(--org-on-primary)] ${full ? "py-24 sm:py-32" : "py-14 sm:py-20"}`}
        >
          {image?.url && (
            <>
              <Picture
                media={ctx.media}
                id={p.image}
                priority={first}
                className="absolute inset-0 size-full object-cover"
              />
              <div className="absolute inset-0 bg-black/45" aria-hidden />
            </>
          )}
          <div className={`relative ${container} ${center ? "text-center" : ""}`}>
            <div className={`max-w-3xl ${center ? "mx-auto" : ""}`}>
              {first ? (
                <h1
                  className="font-[family-name:var(--org-heading-font)] [font-weight:var(--org-heading-weight)] leading-tight"
                  style={h2Style(1)}
                >
                  {p.heading}
                </h1>
              ) : (
                <h2
                  className="font-[family-name:var(--org-heading-font)] [font-weight:var(--org-heading-weight)] leading-tight"
                  style={h2Style(1)}
                >
                  {p.heading}
                </h2>
              )}
              {p.subheading && <p className="mt-4 text-lg leading-8 opacity-90">{p.subheading}</p>}
              {(p.primary_cta || p.secondary_cta) && (
                <div className={`mt-8 flex flex-wrap gap-3 ${center ? "justify-center" : ""}`}>
                  {p.primary_cta && <ButtonLink link={p.primary_cta} variant="secondary" />}
                  {p.secondary_cta && <ButtonLink link={p.secondary_cta} variant="outline" />}
                </div>
              )}
            </div>
          </div>
        </section>
      );
    }
    case "rich_text":
      return (
        <Section>
          <div className="max-w-3xl">
            {block.props.heading && (
              <h2 className={`${heading} mb-5`} style={h2Style(2)}>
                {block.props.heading}
              </h2>
            )}
            <Rich nodes={block.props.content} />
          </div>
        </Section>
      );
    case "image":
      return (
        <Section>
          <figure className={block.props.width === "full" ? "" : "mx-auto max-w-4xl"}>
            <Picture
              media={ctx.media}
              id={block.props.image}
              className="h-auto w-full rounded-[var(--org-radius)]"
            />
            {block.props.caption && (
              <figcaption className="mt-2 text-center text-sm text-[var(--org-muted)]">
                {block.props.caption}
              </figcaption>
            )}
          </figure>
        </Section>
      );
    case "image_text": {
      const p = block.props;
      return (
        <Section>
          <div className="grid items-center gap-10 md:grid-cols-2">
            <div className={p.image_side === "right" ? "md:order-2" : ""}>
              <Picture
                media={ctx.media}
                id={p.image}
                className="h-auto w-full rounded-[var(--org-radius)] object-cover"
              />
            </div>
            <div>
              {p.heading && (
                <h2 className={heading} style={h2Style(2)}>
                  {p.heading}
                </h2>
              )}
              {p.text && <p className="mt-4 whitespace-pre-line leading-7">{p.text}</p>}
              {p.cta && (
                <div className="mt-6">
                  <ButtonLink link={p.cta} />
                </div>
              )}
            </div>
          </div>
        </Section>
      );
    }
    case "feature_cards":
      return (
        <Section tone="surface">
          <Intro title={block.props.heading} text={block.props.intro} />
          <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {block.props.items.map((item, i) => {
              const Icon = (item.icon && ICONS[item.icon]) || Sparkles;
              return (
                <li key={i} className="org-card rounded-[var(--org-radius)] bg-[var(--org-bg)] p-6">
                  <Icon className="size-6 text-[var(--org-accent)]" aria-hidden />
                  <h3 className="mt-3 text-lg font-semibold">{item.title}</h3>
                  {item.text && (
                    <p className="mt-2 text-sm leading-6 text-[var(--org-muted)]">{item.text}</p>
                  )}
                </li>
              );
            })}
          </ul>
        </Section>
      );
    case "partner_grid":
      return <PartnerGrid block={block} ctx={ctx} />;
    case "offer_grid":
      return <OfferGrid block={block} ctx={ctx} />;
    case "membership_plans":
      return <MembershipPlans block={block} ctx={ctx} />;
    case "cta": {
      const style = block.props.style ?? "primary";
      const tone =
        style === "secondary"
          ? "bg-[var(--org-secondary)] text-[var(--org-on-secondary)]"
          : style === "outline"
            ? "bg-[var(--org-bg)] text-[var(--org-text)] border-y border-[var(--org-muted)]/30"
            : "bg-[var(--org-primary)] text-[var(--org-on-primary)]";
      return (
        <section className={`py-14 sm:py-16 ${tone}`}>
          <div
            className={`${container} flex flex-col items-start gap-5 md:flex-row md:items-center md:justify-between`}
          >
            <div className="max-w-2xl">
              <h2
                className="font-[family-name:var(--org-heading-font)] [font-weight:var(--org-heading-weight)]"
                style={h2Style(2)}
              >
                {block.props.heading}
              </h2>
              {block.props.text && <p className="mt-2 opacity-90">{block.props.text}</p>}
            </div>
            <ButtonLink
              link={block.props.button}
              variant={style === "primary" ? "secondary" : "primary"}
            />
          </div>
        </section>
      );
    }
    case "stats":
      return (
        <Section>
          <Intro title={block.props.heading} />
          <dl className="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            {block.props.items.map((item, i) => (
              <div
                key={i}
                className="org-card rounded-[var(--org-radius)] bg-[var(--org-surface)] p-6"
              >
                <dt className="text-sm text-[var(--org-muted)]">{item.label}</dt>
                <dd className="mt-1 text-3xl font-bold text-[var(--org-emphasis)]">{item.value}</dd>
              </div>
            ))}
          </dl>
        </Section>
      );
    case "testimonials":
      return (
        <Section tone="surface">
          <Intro title={block.props.heading} />
          <ul className="grid gap-5 md:grid-cols-3">
            {block.props.items.map((t, i) => (
              <li key={i} className="org-card rounded-[var(--org-radius)] bg-[var(--org-bg)] p-6">
                <blockquote className="leading-7">“{t.quote}”</blockquote>
                <p className="mt-4 text-sm font-semibold">
                  {t.name}
                  {t.role && (
                    <span className="font-normal text-[var(--org-muted)]"> · {t.role}</span>
                  )}
                </p>
              </li>
            ))}
          </ul>
        </Section>
      );
    case "contact": {
      const c = ctx.site.website.contact;
      const p = block.props;
      const rows: [LucideIcon, ReactNode][] = [];
      if (p.show_email !== false && c.email)
        rows.push([
          Mail,
          <a key="e" className="text-[var(--org-link)] hover:underline" href={`mailto:${c.email}`}>
            {c.email}
          </a>,
        ]);
      if (p.show_phone !== false && c.phone)
        rows.push([
          Phone,
          <a
            key="p"
            className="text-[var(--org-link)] hover:underline"
            href={`tel:${c.phone.replace(/[^0-9+]/g, "")}`}
          >
            {c.phone}
          </a>,
        ]);
      if (p.show_address !== false && c.address)
        rows.push([
          MapPin,
          <span key="a" className="whitespace-pre-line">
            {c.address}
          </span>,
        ]);
      return (
        <Section>
          <Intro title={p.heading} text={p.text} />
          {rows.length === 0 ? (
            <p className="text-[var(--org-muted)]">Contact details will be added soon.</p>
          ) : (
            <ul className="space-y-3">
              {rows.map(([Icon, content], i) => (
                <li key={i} className="flex items-start gap-3">
                  <Icon className="mt-0.5 size-5 text-[var(--org-accent)]" aria-hidden />
                  {content}
                </li>
              ))}
            </ul>
          )}
        </Section>
      );
    }
    case "faq":
      return (
        <Section>
          <Intro title={block.props.heading} />
          <div className="max-w-3xl divide-y divide-[var(--org-muted)]/20">
            {block.props.items.map((item, i) => (
              <details key={i} className="group py-4">
                <summary className="cursor-pointer list-none font-semibold marker:hidden">
                  {item.question}
                </summary>
                <p className="mt-2 whitespace-pre-line leading-7 text-[var(--org-muted)]">
                  {item.answer}
                </p>
              </details>
            ))}
          </div>
        </Section>
      );
    case "spacer":
      return (
        <div
          aria-hidden
          className={
            { sm: "h-6", md: "h-12", lg: "h-24" }[block.props.size ?? "md"] + " bg-[var(--org-bg)]"
          }
        />
      );
    default:
      if (isMainSiteBlock(block)) return <MainSiteBlockView block={block} ctx={ctx} />;
      return null; // unknown block types (newer API) are skipped, never rendered raw
  }
}

export function Blocks({ blocks, ctx }: { blocks: Block[]; ctx: BlockContext }) {
  return (
    <SiteLinksProvider organization={ctx.site.organization.slug}>
      {blocks.map((block, i) => (
        <BlockView key={block.id} block={block} ctx={ctx} first={i === 0} />
      ))}
    </SiteLinksProvider>
  );
}
