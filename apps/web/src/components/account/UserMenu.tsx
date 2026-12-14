"use client";

import Link from "next/link";
import { useEffect, useId, useRef, useState } from "react";
import { AnimatePresence, motion } from "motion/react";
import { ChevronDown, LogOut, UserRound } from "lucide-react";
import { signOut } from "@/lib/auth/customer-client";
import { forgetOrganization } from "@/lib/auth/org-routing";
import { myPhotoUrl } from "@/lib/auth/use-account";
import type { MyProfile } from "@/lib/account/types";

/** The signed-in area, as listed in every account menu (followed by "Sign out"). */
export const ACCOUNT_LINKS = [
  { href: "/account/profile", label: "My profile", icon: UserRound },
] as const;

/** The member profile inside an organization website, so its own header and footer stay. */
export const orgProfileHref = (home: string) => `${home.replace(/\/+$/, "")}/profile/`;

export const displayName = (p: MyProfile) =>
  [p.first_name, p.last_name].filter(Boolean).join(" ") || p.email;

export const initials = (p: MyProfile) =>
  ((p.first_name?.[0] ?? "") + (p.last_name?.[0] ?? "")).toUpperCase() ||
  p.email[0]?.toUpperCase() ||
  "?";

/**
 * Signs out, forgets per-customer browser hints and loads `destination` afresh, so no page
 * keeps showing the previous customer (and no account guard races the navigation).
 */
export async function signOutAndLeave(destination = "/"): Promise<void> {
  try {
    await signOut();
  } catch {
    // Already signed out or the API is unreachable: leave anyway.
  }
  forgetOrganization();
  window.location.assign(destination);
}

export function Avatar({
  profile,
  className = "size-9",
}: {
  profile: MyProfile;
  className?: string;
}) {
  const [broken, setBroken] = useState(false);
  return (
    <span
      aria-hidden
      className={`relative flex shrink-0 items-center justify-center overflow-hidden rounded-full border border-gold/50 bg-gradient-to-br from-gold/30 via-[#1a150c] to-black text-[13px] font-semibold tracking-wide text-gold-light ${className}`}
    >
      {profile.has_photo && !broken ? (
        // eslint-disable-next-line @next/next/no-img-element -- private photo streamed by the API with the session cookie
        <img
          src={myPhotoUrl(0)}
          alt=""
          className="size-full object-cover"
          onError={() => setBroken(true)}
        />
      ) : (
        initials(profile)
      )}
    </span>
  );
}

type Tone = "main" | "org";

/**
 * Account button with a dropdown of the signed-in area. `tone="org"` takes the organization
 * website's theme colours (CSS variables) instead of the Ceylon Rewards gold.
 */
export function UserMenu({
  profile,
  tone = "main",
  afterSignOut = "/",
  profileHref = "/account/profile",
}: {
  profile: MyProfile;
  tone?: Tone;
  afterSignOut?: string;
  /** Where "My profile" goes: the organization website's own profile page on an org site. */
  profileHref?: string;
}) {
  const [open, setOpen] = useState(false);
  const [busy, setBusy] = useState(false);
  const root = useRef<HTMLDivElement>(null);
  const button = useRef<HTMLButtonElement>(null);
  const menuId = useId();

  useEffect(() => {
    if (!open) return;
    const onDown = (e: PointerEvent) => {
      if (!root.current?.contains(e.target as Node)) setOpen(false);
    };
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") {
        setOpen(false);
        button.current?.focus();
      }
    };
    document.addEventListener("pointerdown", onDown);
    document.addEventListener("keydown", onKey);
    // Focus the first item so the menu can be used from the keyboard straight away.
    root.current?.querySelector<HTMLElement>("[role=menuitem]")?.focus();
    return () => {
      document.removeEventListener("pointerdown", onDown);
      document.removeEventListener("keydown", onKey);
    };
  }, [open]);

  function onMenuKey(e: React.KeyboardEvent<HTMLDivElement>) {
    if (!["ArrowDown", "ArrowUp", "Home", "End"].includes(e.key)) return;
    e.preventDefault();
    const items = Array.from(root.current?.querySelectorAll<HTMLElement>("[role=menuitem]") ?? []);
    const at = items.indexOf(document.activeElement as HTMLElement);
    const next =
      e.key === "Home"
        ? 0
        : e.key === "End"
          ? items.length - 1
          : (at + (e.key === "ArrowDown" ? 1 : -1) + items.length) % items.length;
    items[next]?.focus();
  }

  function onSignOut() {
    setBusy(true);
    void signOutAndLeave(afterSignOut);
  }

  const org = tone === "org";
  const trigger = org
    ? "border-current/20 hover:border-current/50"
    : "border-white/10 bg-black/40 hover:border-gold/50 hover:bg-gold/5";
  const panel = org
    ? "border-[color-mix(in_srgb,var(--org-text)_12%,transparent)] bg-[var(--org-surface)] text-[var(--org-text)]"
    : "border-gold/25 bg-[#0c0a08]/95 text-foreground backdrop-blur-xl";
  const item = org
    ? "hover:bg-[color-mix(in_srgb,var(--org-primary)_10%,transparent)] focus-visible:bg-[color-mix(in_srgb,var(--org-primary)_10%,transparent)]"
    : "hover:bg-gold/10 hover:text-gold-light focus-visible:bg-gold/10 focus-visible:text-gold-light";

  return (
    <div ref={root} className="relative">
      <button
        ref={button}
        type="button"
        aria-haspopup="menu"
        aria-expanded={open}
        aria-controls={open ? menuId : undefined}
        aria-label={`Account menu for ${displayName(profile)}`}
        onClick={() => setOpen((v) => !v)}
        className={`flex h-11 items-center gap-2 rounded-full border py-1 pl-1 pr-3 transition-colors duration-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold/60 ${trigger}`}
      >
        <Avatar profile={profile} />
        <span className="hidden max-w-[9rem] truncate text-sm font-medium xl:inline">
          {profile.first_name ?? "Account"}
        </span>
        <ChevronDown
          aria-hidden
          className={`size-4 opacity-70 transition-transform duration-300 ${open ? "rotate-180" : ""}`}
        />
      </button>

      <AnimatePresence>
        {open && (
          <motion.div
            id={menuId}
            role="menu"
            aria-label="Account"
            onKeyDown={onMenuKey}
            initial={{ opacity: 0, y: -6, scale: 0.98 }}
            animate={{ opacity: 1, y: 0, scale: 1 }}
            exit={{ opacity: 0, y: -6, scale: 0.98 }}
            transition={{ duration: 0.18 }}
            className={`absolute right-0 top-[calc(100%+10px)] z-[80] w-72 origin-top-right overflow-hidden rounded-2xl border shadow-[0_24px_60px_-20px_rgba(0,0,0,0.9)] ${panel}`}
          >
            <div className="flex items-center gap-3 border-b border-current/10 p-4">
              <Avatar profile={profile} className="size-11" />
              <div className="min-w-0">
                <p className="truncate text-sm font-semibold">{displayName(profile)}</p>
                <p className="truncate text-xs opacity-60">{profile.email}</p>
              </div>
            </div>
            <div className="p-1.5">
              {ACCOUNT_LINKS.map(({ href, label, icon: Icon }) => {
                const target = href === "/account/profile" ? profileHref : href;
                const className = `flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm outline-none transition-colors ${item}`;
                const body = (
                  <>
                    <Icon aria-hidden className="size-4 opacity-70" />
                    {label}
                  </>
                );
                // Organization pages are served from a placeholder: load them with a full page load.
                return org ? (
                  <a key={href} href={target} role="menuitem" className={className}>
                    {body}
                  </a>
                ) : (
                  <Link
                    key={href}
                    href={target}
                    role="menuitem"
                    onClick={() => setOpen(false)}
                    className={className}
                  >
                    {body}
                  </Link>
                );
              })}
            </div>
            <div className="border-t border-current/10 p-1.5">
              <button
                type="button"
                role="menuitem"
                disabled={busy}
                onClick={onSignOut}
                className={`flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm outline-none transition-colors disabled:opacity-50 ${item}`}
              >
                <LogOut aria-hidden className="size-4 opacity-70" />
                {busy ? "Signing out…" : "Sign out"}
              </button>
            </div>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  );
}
