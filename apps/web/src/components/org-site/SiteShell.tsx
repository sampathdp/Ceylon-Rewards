"use client";

import Link from "next/link";
import { useEffect, useState, type CSSProperties, type ReactNode } from "react";
import Image from "next/image";
import { usePathname } from "next/navigation";
import { LogIn, LogOut, Menu, UserRound, X } from "lucide-react";
import {
  Avatar,
  UserMenu,
  displayName,
  orgProfileHref,
  signOutAndLeave,
} from "@/components/account/UserMenu";
import { useCustomerSession } from "@/lib/auth/use-account";
import type { MyProfile } from "@/lib/account/types";
import { themeVars } from "@/lib/org-site/theme";
import type { NavLink, Site } from "@/lib/org-site/types";
import { safeHref } from "./Blocks";

/**
 * Header, footer and theme of an organization website. The theme is applied as CSS custom
 * properties on the wrapper only, so it can never leak into the Ceylon Rewards site or the admin.
 */

const trim = (path: string) => path.replace(/\/+$/, "") || "/";

function NavAnchor({
  link,
  className,
  current = false,
}: {
  link: NavLink;
  className: string;
  current?: boolean;
}) {
  const href = safeHref(link.href);
  if (!href) return null;
  return (
    <a
      href={href}
      className={className}
      aria-current={current ? "page" : undefined}
      {...(link.new_tab ? { target: "_blank", rel: "noopener noreferrer" } : {})}
    >
      {link.label}
    </a>
  );
}

/** Signed-in state for the live website; admin previews render the signed-out state without asking the API. */
function useMember(live: boolean): MyProfile | null | undefined {
  const session = useCustomerSession(live);
  return live ? session : null;
}

export function SiteShell({
  site,
  children,
  banner,
  members = false,
}: {
  site: Site;
  children: ReactNode;
  /** Shown above the header, e.g. the admin preview notice. */
  banner?: ReactNode;
  /** Live website: check the visitor's session and show the member menu. Off in admin previews. */
  members?: boolean;
}) {
  const [open, setOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const pathname = trim(usePathname() ?? "/");
  const member = useMember(members);

  useEffect(() => {
    const on = () => setScrolled(window.scrollY > 8);
    on();
    window.addEventListener("scroll", on, { passive: true });
    return () => window.removeEventListener("scroll", on);
  }, []);

  // Close the mobile menu after navigating.
  // eslint-disable-next-line react-hooks/set-state-in-effect -- reset on navigation
  useEffect(() => setOpen(false), [pathname]);

  const { branding, website, navigation, organization } = site;
  const appearance = branding.appearance;
  const logo = branding.assets.logo;
  const home = `/${organization.slug}`;
  const profileHref = orgProfileHref(home);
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
  const isCurrent = (link: NavLink) => {
    const href = safeHref(link.href);
    return !!href && href.startsWith("/") && trim(href.split(/[?#]/)[0]) === pathname;
  };
  const register = `/register?organization=${encodeURIComponent(organization.slug)}`;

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
      <header
        className={`sticky top-0 z-40 transition-shadow duration-300 ${headerTone} ${
          scrolled ? "shadow-[0_10px_30px_-12px_rgba(0,0,0,0.45)]" : ""
        }`}
      >
        <div
          className={`mx-auto flex w-full max-w-[var(--org-container)] items-center gap-6 px-5 transition-[min-height] duration-300 sm:px-8 ${
            scrolled ? "min-h-16" : "min-h-[4.5rem]"
          }`}
        >
          <a href={home} className="flex shrink-0 items-center gap-3 font-semibold">
            {logo?.url ? (
              <Image
                src={logo.url}
                alt={logo.alt || website.display_name}
                width={logo.width ?? 160}
                height={logo.height ?? 48}
                unoptimized
                priority
                className="h-10 w-auto max-w-[220px] object-contain sm:h-12"
              />
            ) : (
              <span className="font-[family-name:var(--org-heading-font)] text-lg">
                {website.display_name}
              </span>
            )}
          </a>
          <nav
            aria-label="Main"
            className={`hidden flex-1 items-center gap-1 font-[family-name:var(--org-nav-font)] text-sm font-semibold lg:flex ${align}`}
          >
            {navigation.header.map((link, i) => {
              const current = isCurrent(link);
              return (
                <NavAnchor
                  key={i}
                  link={link}
                  current={current}
                  className={`relative rounded-full px-3.5 py-2 transition-colors duration-200 after:absolute after:inset-x-3.5 after:-bottom-0.5 after:h-0.5 after:origin-left after:rounded-full after:bg-[var(--org-accent)] after:transition-transform after:duration-300 ${
                    current
                      ? "bg-current/10 opacity-100 after:scale-x-100"
                      : "opacity-80 after:scale-x-0 hover:bg-current/5 hover:opacity-100 hover:after:scale-x-100"
                  }`}
                />
              );
            })}
          </nav>

          <div className="ml-auto hidden items-center gap-2 lg:ml-0 lg:flex">
            {member === undefined && (
              <span aria-hidden className="size-11 animate-pulse rounded-full bg-current/10" />
            )}
            {member === null && (
              <>
                <Link
                  href="/login"
                  className="inline-flex min-h-11 items-center gap-2 rounded-full px-4 text-sm font-semibold opacity-85 transition-opacity hover:opacity-100"
                >
                  <LogIn aria-hidden className="size-4" />
                  Sign in
                </Link>
                <a
                  href={register}
                  className="org-button inline-flex min-h-11 items-center bg-[var(--org-button)] px-5 text-sm font-semibold text-[var(--org-on-button)] transition hover:opacity-90"
                >
                  Join now
                </a>
              </>
            )}
            {member && (
              <UserMenu
                profile={member}
                tone="org"
                afterSignOut={home}
                profileHref={profileHref}
              />
            )}
          </div>

          <button
            type="button"
            className="ml-auto inline-flex size-11 items-center justify-center rounded-full transition-colors hover:bg-current/10 lg:hidden"
            aria-expanded={open}
            aria-controls="org-mobile-nav"
            aria-label={open ? "Close menu" : "Open menu"}
            onClick={() => setOpen(!open)}
          >
            {open ? <X className="size-6" aria-hidden /> : <Menu className="size-6" aria-hidden />}
          </button>
        </div>
        {open && (
          <div id="org-mobile-nav" className="border-t border-current/15 px-5 pb-5 lg:hidden">
            {member && (
              <div className="mt-4 flex items-center gap-3 rounded-[var(--org-radius)] bg-current/5 p-3">
                <Avatar profile={member} className="size-10" />
                <div className="min-w-0">
                  <p className="truncate text-sm font-semibold">{displayName(member)}</p>
                  <p className="truncate text-xs opacity-70">{member.email}</p>
                </div>
              </div>
            )}
            <nav aria-label="Main">
              <ul className="flex flex-col">
                {navigation.header.map((link, i) => {
                  const current = isCurrent(link);
                  return (
                    <li key={i}>
                      <NavAnchor
                        link={link}
                        current={current}
                        className={`flex min-h-12 items-center border-b border-current/10 font-semibold ${
                          current ? "text-[var(--org-accent)]" : "opacity-90"
                        }`}
                      />
                    </li>
                  );
                })}
              </ul>
            </nav>
            {member && (
              <nav aria-label="Account" className="mt-4">
                <a
                  href={profileHref}
                  aria-current={pathname === trim(profileHref) ? "page" : undefined}
                  className="flex min-h-11 items-center gap-2 rounded-[var(--org-radius)] border border-current/15 px-3 text-xs font-semibold"
                >
                  <UserRound aria-hidden className="size-3.5 shrink-0 opacity-70" />
                  My profile
                </a>
              </nav>
            )}
            <div className="mt-4 grid gap-2">
              {member === null && (
                <>
                  <a
                    href={register}
                    className="org-button inline-flex min-h-12 items-center justify-center bg-[var(--org-button)] text-sm font-semibold text-[var(--org-on-button)]"
                  >
                    Join now
                  </a>
                  <Link
                    href="/login"
                    className="org-button inline-flex min-h-12 items-center justify-center gap-2 border border-current/25 text-sm font-semibold"
                  >
                    <LogIn aria-hidden className="size-4" />
                    Sign in
                  </Link>
                </>
              )}
              {member && (
                <button
                  type="button"
                  onClick={() => void signOutAndLeave(home)}
                  className="org-button inline-flex min-h-12 items-center justify-center gap-2 border border-current/25 text-sm font-semibold"
                >
                  <LogOut aria-hidden className="size-4" />
                  Sign out
                </button>
              )}
            </div>
          </div>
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
