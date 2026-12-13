"use client";

import Link from "next/link";
import { useState, type CSSProperties, type ReactNode } from "react";
import Image from "next/image";
import { Menu, X } from "lucide-react";
import { themeVars } from "@/lib/org-site/theme";
import type { NavLink, Site } from "@/lib/org-site/types";
import { safeHref } from "./Blocks";

/**
 * Header, footer and theme of an organization website. The theme is applied as CSS custom
 * properties on the wrapper only, so it can never leak into the Ceylon Rewards site or the admin.
 */

function NavAnchor({ link, className }: { link: NavLink; className: string }) {
  const href = safeHref(link.href);
  if (!href) return null;
  return (
    <a
      href={href}
      className={className}
      {...(link.new_tab ? { target: "_blank", rel: "noopener noreferrer" } : {})}
    >
      {link.label}
    </a>
  );
}

export function SiteShell({
  site,
  children,
  banner,
}: {
  site: Site;
  children: ReactNode;
  /** Shown above the header, e.g. the admin preview notice. */
  banner?: ReactNode;
}) {
  const [open, setOpen] = useState(false);
  const { branding, website, navigation, organization } = site;
  const appearance = branding.appearance;
  const logo = branding.assets.logo;
  const home = `/${organization.slug}`;
  const buttonRadius = appearance.button_style === "pill" ? "999px" : "var(--org-radius)";
  const cardStyle = {
    flat: "none",
    bordered: "0 0 0 1px color-mix(in srgb, var(--org-text) 12%, transparent)",
    shadow: "0 10px 30px -12px rgba(0,0,0,.25)",
  }[appearance.card_style ?? "bordered"];
  const style = {
    ...themeVars(branding),
    "--org-button-radius": buttonRadius,
    "--org-card-shadow": cardStyle,
  } as CSSProperties;
  const headerTone =
    appearance.header_style === "minimal"
      ? "bg-[var(--org-bg)] text-[var(--org-text)] border-b border-[var(--org-muted)]/15"
      : appearance.header_style === "transparent"
        ? "bg-[var(--org-bg)]/80 backdrop-blur text-[var(--org-text)]"
        : "bg-[var(--org-primary)] text-[var(--org-on-primary)]";
  const footerTone =
    appearance.footer_style === "dark"
      ? "bg-[#0b0d12] text-white"
      : "bg-[var(--org-surface)] text-[var(--org-text)]";
  const align = appearance.nav_layout === "center" ? "justify-center" : "justify-end";

  return (
    <div
      style={style}
      className="org-site flex min-h-dvh flex-col bg-[var(--org-bg)] font-[family-name:var(--org-body-font)] [font-weight:var(--org-body-weight)] text-[length:var(--org-base-size)] text-[var(--org-text)]"
      lang={website.language}
    >
      <style>{`.org-site .org-button{border-radius:var(--org-button-radius)}.org-site .org-card{box-shadow:var(--org-card-shadow)}.org-site a:focus-visible,.org-site button:focus-visible,.org-site summary:focus-visible{outline:3px solid var(--org-accent);outline-offset:2px}`}</style>
      {banner}
      <a
        href="#org-main"
        className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:bg-white focus:px-3 focus:py-2 focus:text-black"
      >
        Skip to content
      </a>
      <header className={`sticky top-0 z-40 ${headerTone}`}>
        <div className="mx-auto flex min-h-16 w-full max-w-[var(--org-container)] items-center gap-6 px-5 sm:px-8">
          <a href={home} className="flex shrink-0 items-center gap-3 font-semibold">
            {logo?.url ? (
              <Image
                src={logo.url}
                alt={logo.alt || website.display_name}
                width={logo.width ?? 160}
                height={logo.height ?? 48}
                unoptimized
                priority
                className="h-10 w-auto object-contain"
              />
            ) : (
              <span className="font-[family-name:var(--org-heading-font)] text-lg">
                {website.display_name}
              </span>
            )}
          </a>
          <nav
            aria-label="Main"
            className={`hidden flex-1 items-center gap-6 font-[family-name:var(--org-nav-font)] text-sm font-semibold md:flex ${align}`}
          >
            {navigation.header.map((link, i) => (
              <NavAnchor
                key={i}
                link={link}
                className="opacity-90 hover:opacity-100 hover:underline"
              />
            ))}
          </nav>
          <button
            type="button"
            className="ml-auto inline-flex size-11 items-center justify-center md:hidden"
            aria-expanded={open}
            aria-controls="org-mobile-nav"
            aria-label={open ? "Close menu" : "Open menu"}
            onClick={() => setOpen(!open)}
          >
            {open ? <X className="size-6" aria-hidden /> : <Menu className="size-6" aria-hidden />}
          </button>
        </div>
        {open && (
          <nav
            id="org-mobile-nav"
            aria-label="Main"
            className="border-t border-current/15 px-5 pb-4 md:hidden"
          >
            <ul className="flex flex-col">
              {navigation.header.map((link, i) => (
                <li key={i}>
                  <NavAnchor link={link} className="block py-3 font-semibold" />
                </li>
              ))}
            </ul>
          </nav>
        )}
      </header>
      <main id="org-main" className="flex-1">
        {children}
      </main>
      <footer className={footerTone}>
        <div className="mx-auto grid w-full max-w-[var(--org-container)] gap-8 px-5 py-12 sm:px-8 md:grid-cols-3">
          <div>
            <p className="font-[family-name:var(--org-heading-font)] text-lg font-semibold">
              {website.display_name}
            </p>
            {website.tagline && <p className="mt-2 text-sm opacity-75">{website.tagline}</p>}
          </div>
          {navigation.footer.length > 0 && (
            <nav aria-label="Footer">
              <ul className="space-y-2 text-sm">
                {navigation.footer.map((link, i) => (
                  <li key={i}>
                    <NavAnchor
                      link={link}
                      className="opacity-80 hover:opacity-100 hover:underline"
                    />
                  </li>
                ))}
              </ul>
            </nav>
          )}
          <div className="space-y-1 text-sm opacity-80">
            {website.contact.email && <p>{website.contact.email}</p>}
            {website.contact.phone && <p>{website.contact.phone}</p>}
            {website.social_links.length > 0 && (
              <ul className="flex flex-wrap gap-3 pt-2">
                {website.social_links.map((s) => {
                  const href = safeHref(s.url);
                  return href ? (
                    <li key={s.url}>
                      <a
                        href={href}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="capitalize hover:underline"
                      >
                        {s.platform}
                      </a>
                    </li>
                  ) : null;
                })}
              </ul>
            )}
          </div>
        </div>
        <div className="border-t border-current/10 py-4 text-center text-xs opacity-70">
          Membership benefits powered by{" "}
          <Link href="/" className="underline">
            Ceylon Rewards
          </Link>
        </div>
      </footer>
    </div>
  );
}
