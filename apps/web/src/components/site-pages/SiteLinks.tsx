"use client";

import Link from "next/link";
import { createContext, useContext, type ComponentProps, type ReactNode } from "react";

/**
 * Lets the Ceylon Rewards page sections run inside an organization website. Outside a provider
 * every href is left as it is. Inside one (/{organization}/...), links to the pages an organization
 * website shares with the main site stay on that website, and "/register" registers for that
 * organization; every other link (partner detail, categories, contact, terms) keeps pointing at the
 * main site.
 */

/** Main-site paths that every organization website also has, at /{organization}{path}. */
export const SHARED_PAGES = ["/", "/partners", "/offers", "/membership", "/how-it-works"] as const;

type SiteLinks = { base: string; organization: string } | null;

const SiteLinksContext = createContext<SiteLinks>(null);

export function SiteLinksProvider({
  organization,
  children,
}: {
  organization: string;
  children: ReactNode;
}) {
  return (
    <SiteLinksContext.Provider value={{ base: `/${organization}`, organization }}>
      {children}
    </SiteLinksContext.Provider>
  );
}

export function mapSiteHref(href: string, links: SiteLinks): string {
  if (!links || !href.startsWith("/") || href.startsWith("//")) return href;
  const cut = href.search(/[?#]/);
  const path = cut === -1 ? href : href.slice(0, cut);
  const rest = cut === -1 ? "" : href.slice(cut);
  if ((SHARED_PAGES as readonly string[]).includes(path)) {
    return `${links.base}${path === "/" ? "" : path}${rest}`;
  }
  if (path === "/register") {
    const query = new URLSearchParams(rest.startsWith("?") ? rest.slice(1).split("#")[0] : "");
    query.set("organization", links.organization);
    return `/register?${query.toString()}`;
  }
  return href;
}

export function useSiteHref(href: string): string {
  return mapSiteHref(href, useContext(SiteLinksContext));
}

/** next/link with the href mapped for the current website. */
export function SiteLink({
  href,
  ...rest
}: Omit<ComponentProps<typeof Link>, "href"> & { href: string }) {
  return <Link href={useSiteHref(href)} {...rest} />;
}

/** Renders its children on the main site only (e.g. structured data naming main-site addresses). */
export function MainSiteOnly({ children }: { children: ReactNode }) {
  return useContext(SiteLinksContext) ? null : children;
}
