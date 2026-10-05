import { fallbackCover } from "@/lib/data/categories";
import type { ApiDiscount, ApiImage, ApiOffer, ApiPartner } from "@/lib/api/public";

/**
 * View models for the partner directory. Everything comes from the API
 * (`mapPartner`); this file holds no partner content. Copy that is not partner
 * data (the standard member terms) lives in `site.ts`.
 */
export type OpeningHours = { day: string; hours: string };

/** A member benefit, ready to display: `badge` for pills, `figure` for the big number. */
export type Privilege = {
  /** "15% privilege", "LKR 500 off", "Member benefit" */
  badge: string;
  /** "15%", "LKR 500", "Perk" */
  figure: string;
  /** Sentence fragment: "15% off", "LKR 500 off", or the partner's own wording */
  text: string;
  /** Percent value when the benefit is a percentage, for sorting */
  percent: number | null;
};

export type Partner = {
  id: string;
  name: string;
  slug: string;
  /** Initials shown when no logo exists */
  logoText: string;
  logo: string | null;
  coverImage: string;
  coverAlt: string;
  category: string; // category slug
  categoryName: string;
  location: string;
  district: string;
  description: string;
  privilege: Privilege | null;
  offerTitle: string | null;
  offerDescription: string | null;
  openingHours: OpeningHours[];
  featured: boolean;
  website: string | null;
};

export type OfferCard = {
  id: string;
  title: string;
  summary: string;
  partnerName: string;
  partnerSlug: string;
  categoryName: string;
  coverImage: string;
  coverAlt: string;
  privilege: Privilege | null;
  featured: boolean;
  endsAt: string | null;
  ctaLabel: string | null;
  ctaUrl: string | null;
};

const DAYS = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"];

export function initials(name: string): string {
  const words = name.replace(/&/g, " ").split(/\s+/).filter(Boolean);
  const letters = words.length > 1 ? words.slice(0, 2).map((w) => w[0]) : [name.slice(0, 2)];
  return letters.join("").toUpperCase();
}

function money(amountMinor: number, currency: string): string {
  const value = amountMinor / 100;
  return `${currency} ${value.toLocaleString("en-LK", { maximumFractionDigits: 2 })}`;
}

export function toPrivilege(d: ApiDiscount | null | undefined): Privilege | null {
  if (!d) return null;
  if (d.type === "percentage" && d.percent !== null) {
    const p = Number(d.percent);
    const text = `${Number.isInteger(p) ? p : p.toFixed(1)}%`;
    return { badge: `${text} privilege`, figure: text, text: `${text} off`, percent: p };
  }
  if (d.type === "fixed_amount" && d.fixed) {
    const text = money(d.fixed.amount, d.fixed.currency);
    return { badge: `${text} off`, figure: text, text: `${text} off`, percent: null };
  }
  return { badge: "Member benefit", figure: "Perk", text: d.benefit ?? d.title, percent: null };
}

/** The best current benefit: the API lists discounts best-first. */
const bestDiscount = (p: ApiPartner): ApiDiscount | undefined => p.discounts?.[0];

function image(img: ApiImage | null | undefined): { url: string; alt: string } | null {
  return img?.url ? { url: img.url, alt: img.alt ?? "" } : null;
}

const clock = (t: string) => t.replace(/^0/, "");

/** Groups consecutive days with identical hours: "Monday – Friday · 09:00 – 18:00". */
export function formatHours(
  rows: { weekday: number; opens_at: string; closes_at: string }[],
): OpeningHours[] {
  if (rows.length === 0) return [];

  const byDay = new Map<number, string[]>();
  for (const r of rows) {
    const text =
      r.opens_at === "00:00" && r.closes_at >= "23:59"
        ? "Open 24 hours"
        : `${clock(r.opens_at)} – ${clock(r.closes_at)}`;
    byDay.set(r.weekday, [...(byDay.get(r.weekday) ?? []), text]);
  }

  const out: { first: number; last: number; hours: string }[] = [];
  for (let day = 1; day <= 7; day++) {
    const hours = byDay.get(day)?.join(", ") ?? "Closed";
    const prev = out[out.length - 1];
    if (prev && prev.hours === hours && prev.last === day - 1) prev.last = day;
    else out.push({ first: day, last: day, hours });
  }

  return out.map((g) => ({
    day: g.first === g.last ? DAYS[g.first - 1] : `${DAYS[g.first - 1]} – ${DAYS[g.last - 1]}`,
    hours: g.hours,
  }));
}

export function mapPartner(p: ApiPartner): Partner {
  const primaryCategory = p.categories?.find((c) => c.is_primary) ?? p.categories?.[0];
  const location = p.locations?.find((l) => l.is_primary) ?? p.locations?.[0];
  const cover = image(p.cover);
  const discount = bestDiscount(p);

  return {
    id: p.id,
    name: p.name,
    slug: p.slug,
    logoText: initials(p.name),
    logo: image(p.logo)?.url ?? null,
    coverImage: cover?.url ?? fallbackCover(primaryCategory?.slug, p.slug),
    coverAlt: cover?.alt || `${p.name}${primaryCategory ? `, ${primaryCategory.name}` : ""}`,
    category: primaryCategory?.slug ?? "",
    categoryName: primaryCategory?.name ?? "Partner",
    location: location?.city ?? location?.name ?? "",
    district: location?.district.name ?? "",
    description: p.description ?? "",
    privilege: toPrivilege(discount),
    offerTitle: discount?.title ?? null,
    offerDescription: discount?.description ?? null,
    openingHours: formatHours(location?.hours ?? []),
    featured: p.is_featured,
    website: p.website_url,
  };
}

export function mapOffer(o: ApiOffer): OfferCard {
  const category = o.partner?.categories[0];
  const cover = image(o.partner?.cover);

  return {
    id: o.id,
    title: o.title,
    summary: o.summary ?? o.discount?.description ?? "",
    partnerName: o.partner?.name ?? "",
    partnerSlug: o.partner?.slug ?? "",
    categoryName: category?.name ?? "Offer",
    coverImage: cover?.url ?? fallbackCover(category?.slug, o.partner?.slug ?? o.id),
    coverAlt: cover?.alt || (o.partner ? `${o.partner.name}` : ""),
    privilege: toPrivilege(o.discount),
    featured: o.is_featured,
    endsAt: o.ends_at,
    ctaLabel: o.cta_label,
    ctaUrl: o.cta_url,
  };
}
