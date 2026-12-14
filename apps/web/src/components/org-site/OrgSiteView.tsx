"use client";

import Link from "next/link";
import { Suspense, useEffect } from "react";
import { usePathname } from "next/navigation";
import { useApi } from "@/lib/api/use-api";
import { getSite, getSiteMembership, getSitePage } from "@/lib/org-site/api";
import { isOrganizationSlug } from "@/lib/org-site/reserved";
import type { Site, SitePage } from "@/lib/org-site/types";
import { ProfileView } from "@/components/account/ProfileView";
import { AccountLoading } from "@/components/account/AccountLoading";
import { Blocks } from "./Blocks";
import { SiteShell } from "./SiteShell";

/**
 * A published organization website page at /{organization}/{page?}. The static export ships one
 * placeholder page (`_`); it reads the real organization and page from the address and loads the
 * published content from the API, which answers 404 for drafts, suspended sites and unknown slugs.
 */

function useSiteAddress(): { org: string; page: string } {
  const parts = usePathname()
    .split("/")
    .filter(Boolean)
    .map((p) => decodeURIComponent(p));
  return { org: parts[0] ?? "", page: parts[1] ?? "home" };
}

function useDocumentMeta(site: Site | undefined, page: SitePage | undefined) {
  useEffect(() => {
    if (!site || !page) return;
    const title =
      page.seo.title || (page.slug === "home" ? site.website.seo.title : null) || page.title;
    document.title = `${title} | ${site.website.display_name}`;
    const description = page.seo.description || site.website.seo.description;
    let meta = document.querySelector<HTMLMetaElement>('meta[name="description"]');
    if (description) {
      if (!meta) {
        meta = document.createElement("meta");
        meta.name = "description";
        document.head.appendChild(meta);
      }
      meta.content = description;
    }
    let canonical = document.querySelector<HTMLLinkElement>('link[rel="canonical"]');
    if (!canonical) {
      canonical = document.createElement("link");
      canonical.rel = "canonical";
      document.head.appendChild(canonical);
    }
    canonical.href = `${window.location.origin}${page.path}`;
    const favicon = site.branding.assets.favicon?.url;
    if (favicon) {
      let icon = document.querySelector<HTMLLinkElement>('link[rel="icon"]');
      if (!icon) {
        icon = document.createElement("link");
        icon.rel = "icon";
        document.head.appendChild(icon);
      }
      icon.href = favicon;
    }
  }, [site, page]);
}

export function SiteNotFound() {
  // The host serves this placeholder with status 200: keep "not found" answers out of search indexes.
  useEffect(() => {
    const meta = document.createElement("meta");
    meta.name = "robots";
    meta.content = "noindex";
    document.head.appendChild(meta);
    document.title = "Page not found | Ceylon Rewards";
    return () => meta.remove();
  }, []);
  return (
    <main className="grid min-h-dvh place-items-center bg-[#050505] px-6 text-center text-white">
      <div>
        <p className="text-sm uppercase tracking-[0.2em] text-[#DFB74A]">404</p>
        <h1 className="mt-3 text-3xl font-semibold">This page could not be found</h1>
        <p className="mt-3 text-white/70">
          The website or page you are looking for is not available.
        </p>
        <Link
          href="/"
          className="mt-6 inline-block rounded-full bg-[#DFB74A] px-5 py-2.5 font-semibold text-black"
        >
          Go to Ceylon Rewards
        </Link>
      </div>
    </main>
  );
}

/** /{organization}/profile: the member profile inside the website (a page address the API reserves). */
const PROFILE_PAGE = "profile";

function useProfileTitle(site: Site | undefined, active: boolean) {
  useEffect(() => {
    if (active && site) document.title = `Your profile | ${site.website.display_name}`;
  }, [site, active]);
}

function Loading() {
  return (
    <main className="grid min-h-dvh place-items-center" aria-busy="true" aria-live="polite">
      <span className="size-8 animate-spin rounded-full border-4 border-white/10 border-t-[#DFB74A]" />
      <span className="sr-only">Loading…</span>
    </main>
  );
}

export function OrgSiteView() {
  const { org, page } = useSiteAddress();
  const valid = isOrganizationSlug(org) && /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(page);
  const site = useApi(
    () => (valid ? getSite(org) : Promise.reject(new Error("invalid"))),
    `site:${org}`,
  );
  const isProfile = page === PROFILE_PAGE;
  const content = useApi(
    () =>
      valid && !isProfile ? getSitePage(org, page) : Promise.reject(new Error("not a page")),
    `site-page:${org}:${page}`,
  );
  const needsMembership =
    content.data?.blocks.some((b) =>
      ["membership_plans", "cr_membership", "cr_plans"].includes(b.type),
    ) ?? false;
  const membership = useApi(
    () => (needsMembership ? getSiteMembership(org) : Promise.resolve(null)),
    `site-membership:${org}:${needsMembership}`,
  );
  useDocumentMeta(site.data, content.data);
  useProfileTitle(site.data, isProfile);

  if (valid && isProfile) {
    if (site.failed) return <SiteNotFound />;
    if (!site.data) return <Loading />;
    return (
      <SiteShell site={site.data} members>
        <Suspense fallback={<AccountLoading />}>
          <ProfileView home={`/${site.data.organization.slug}`} />
        </Suspense>
      </SiteShell>
    );
  }

  if (!valid || site.failed || content.failed) return <SiteNotFound />;
  if (!site.data || !content.data) return <Loading />;

  return (
    <SiteShell site={site.data} members>
      <Blocks
        blocks={content.data.blocks}
        ctx={{
          site: site.data,
          media: content.data.media,
          membership: membership.data ?? null,
          preview: false,
          path: content.data.path,
        }}
      />
    </SiteShell>
  );
}
