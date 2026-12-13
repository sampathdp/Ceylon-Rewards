"use client";

import { useCallback, useEffect, useState, type ReactNode } from "react";
import { usePathname } from "next/navigation";
import { ApiError } from "@/admin/lib/api/errors";
import { adminApi } from "@/admin/lib/api/client";
import type { Branding, SiteImage } from "@/lib/org-site/types";

/** Shapes of /api/v1/admin/organizations/* (OrganizationController and its siblings). */

export type WebsiteStatus = "draft" | "published" | "suspended" | "archived";

export type OrganizationRow = {
  id: string;
  slug: string;
  name: string;
  legal_name: string | null;
  status: "active" | "suspended" | "inactive";
  is_platform: boolean;
  website: {
    status: WebsiteStatus;
    path: string;
    display_name: string | null;
    published_at: string | null;
  } | null;
  logo_url: string | null;
  primary_color: string | null;
  secondary_color: string | null;
  registration_enabled: boolean;
  memberships_count: number | null;
  pages_count: number | null;
  published_pages_count: number | null;
  updated_at: string | null;
};

export type OrganizationDetail = OrganizationRow & {
  description: string | null;
  email: string | null;
  phone: string | null;
  website_url: string | null;
  address: string | null;
  created_at: string | null;
  stats: {
    active_memberships: number;
    pending_applications: number;
    partners: number;
    offers: number;
    administrators: number;
  };
  branding: Branding;
};

export type Website = {
  organization: { id: string; name: string; slug: string; status: string };
  status: WebsiteStatus;
  path: string;
  public: boolean;
  display_name: string;
  tagline: string | null;
  default_language: "en" | "si" | "ta";
  contact_email: string | null;
  contact_phone: string | null;
  contact_address: string | null;
  social_links: { platform: string; url: string }[];
  seo_title: string | null;
  seo_description: string | null;
  published_at: string | null;
  updated_at: string | null;
  pages: { total: number; published: number; draft: number; changed: number };
};

export type PageSummary = {
  id: string;
  slug: string;
  title: string;
  template: string;
  path: string;
  status: "draft" | "published";
  is_visible: boolean;
  has_unpublished_changes: boolean;
  sort_order: number;
  published_at: string | null;
  updated_at: string | null;
};

export type MediaItem = SiteImage & {
  title: string | null;
  alt_text: string | null;
  size_bytes: number | null;
  mime_type: string | null;
  in_use: boolean;
  created_at: string | null;
};

export type BrandingResponse = Branding & {
  fonts: string[];
  options: Record<string, string[]>;
};

/** The organization id from /admin/organizations/{id}/... in the address (placeholder pages read it here). */
export function useOrganizationAddress(): { organization: string; rest: string[] } {
  const parts = usePathname().split("/").filter(Boolean);
  const at = parts.indexOf("organizations");
  return { organization: decodeURIComponent(parts[at + 1] ?? ""), rest: parts.slice(at + 2) };
}

export const orgPath = (id: string, path = "") =>
  `/admin/organizations/${encodeURIComponent(id)}${path}`;

/** A readable message for any failure: the API's first validation messages, or its detail. */
export function describe(cause: unknown): string {
  if (cause instanceof ApiError) {
    const messages = Object.entries(cause.errors)
      .slice(0, 4)
      .map(([field, list]) => `${field}: ${list[0]}`);
    return messages.length ? `${cause.message} ${messages.join(" · ")}` : cause.message;
  }
  return cause instanceof Error ? cause.message : String(cause);
}

/** Loads one admin resource; `reload` re-fetches, `error` holds a readable message. */
export function useResource<T>(path: string | null) {
  const [data, setData] = useState<T | null>(null);
  const [error, setError] = useState("");
  const [nonce, setNonce] = useState(0);
  const reload = useCallback(() => setNonce((n) => n + 1), []);
  useEffect(() => {
    if (!path) return;
    let live = true;
    adminApi
      .get<{ data: T }>(path)
      .then((result) => {
        if (live) {
          setData(result.data);
          setError("");
        }
      })
      .catch((cause: unknown) => live && setError(describe(cause)));
    return () => {
      live = false;
    };
  }, [path, nonce]);
  return { data, setData, error, reload };
}

/** Runs one mutation with busy/error/success state, so every tab reports outcomes the same way. */
export function useAction() {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");
  const run = useCallback(async <T,>(work: () => Promise<T>, done?: string): Promise<T | null> => {
    setBusy(true);
    setError("");
    setSuccess("");
    try {
      const result = await work();
      if (done) setSuccess(done);
      return result;
    } catch (cause) {
      setError(describe(cause));
      return null;
    } finally {
      setBusy(false);
    }
  }, []);
  return { busy, error, success, run, setError, setSuccess };
}

export function Spinner({ label = "Loading…" }: { label?: string }) {
  return (
    <div
      className="flex flex-col items-center gap-3 py-12 text-[13px] text-[var(--tx-2)]"
      aria-live="polite"
    >
      <span
        className="size-7 animate-spin rounded-full border-[3px] border-[var(--line)] border-t-[var(--ac)]"
        aria-hidden
      />
      {label}
    </div>
  );
}

export function TabBar<K extends string>({
  tabs,
  active,
  onChange,
}: {
  tabs: readonly (readonly [K, string])[];
  active: K;
  onChange: (key: K) => void;
}) {
  return (
    <div role="tablist" aria-label="Organization sections" className="mb-4 flex flex-wrap gap-1.5">
      {tabs.map(([key, label]) => (
        <button
          key={key}
          type="button"
          role="tab"
          aria-selected={active === key}
          onClick={() => onChange(key)}
          className={`inline-flex items-center rounded-lg border px-3 py-2 text-[13px] font-semibold transition ${
            active === key
              ? "border-[var(--ac-line)] bg-[var(--ac-dim)] text-[var(--ac-bright)]"
              : "border-[var(--line)] bg-[var(--bg-1)] text-[var(--tx-1)] hover:border-[var(--ac-line)]"
          }`}
        >
          {label}
        </button>
      ))}
    </div>
  );
}

/** Titled two-column block inside a form. */
export function Section({
  title,
  sub,
  children,
}: {
  title: string;
  sub?: string;
  children: ReactNode;
}) {
  return (
    <fieldset className="mb-6">
      <legend className="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ac-bright)]">
        {title}
      </legend>
      {sub && <p className="mt-1 text-[12px] text-[var(--tx-2)]">{sub}</p>}
      <div className="mt-3 grid gap-4 sm:grid-cols-2">{children}</div>
    </fieldset>
  );
}

export const websiteTone = (status: WebsiteStatus | undefined) =>
  status === "published"
    ? "good"
    : status === "suspended"
      ? "bad"
      : status === "archived"
        ? "neutral"
        : "warn";
