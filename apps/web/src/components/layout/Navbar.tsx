"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useEffect, useState } from "react";
import { AnimatePresence, motion } from "motion/react";
import { LogIn, LogOut, Menu, Search, X } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { Logo } from "./Logo";
import { useSearch } from "@/components/search/SearchProvider";
import {
  ACCOUNT_LINKS,
  Avatar,
  UserMenu,
  displayName,
  signOutAndLeave,
} from "@/components/account/UserMenu";
import { useCustomerSession } from "@/lib/auth/use-account";
import { site } from "@/lib/data/site";

export function Navbar() {
  const pathname = usePathname();
  const { open: openSearch } = useSearch();
  const [scrolled, setScrolled] = useState(false);
  const [menu, setMenu] = useState(false);
  // null: signed out; undefined: still checking (nothing is shown, so there is no flash).
  const customer = useCustomerSession();

  useEffect(() => {
    const on = () => setScrolled(window.scrollY > 20);
    on();
    window.addEventListener("scroll", on, { passive: true });
    return () => window.removeEventListener("scroll", on);
  }, []);

  // Close the drawer whenever the page changes.
  // eslint-disable-next-line react-hooks/set-state-in-effect -- reset on navigation
  useEffect(() => setMenu(false), [pathname]);

  useEffect(() => {
    if (!menu) return;
    const prev = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    const onKey = (e: KeyboardEvent) => e.key === "Escape" && setMenu(false);
    window.addEventListener("keydown", onKey);
    return () => {
      document.body.style.overflow = prev;
      window.removeEventListener("keydown", onKey);
    };
  }, [menu]);

  // Discover and Partners share a destination; show distinct labels but dedupe active state
  const pill = scrolled || pathname === "/";
  const links = site.nav.filter((l, i, a) => a.findIndex((x) => x.href === l.href) === i);

  return (
    <>
      <header className="fixed inset-x-0 top-0 z-50 transition-all duration-500">
        <div
          className={`mx-auto flex items-center justify-between transition-all duration-500 ease-[var(--ease-luxe)] ${
            pill
              ? "mt-3 h-16 max-w-[1220px] rounded-full border border-white/10 bg-black/90 px-6 sm:px-8 shadow-[0_20px_50px_-15px_rgba(0,0,0,0.99)] backdrop-blur-2xl"
              : "h-24 max-w-[1360px] border border-transparent px-5 sm:px-8 lg:px-12"
          }`}
        >
          <Logo compact={pill} />

          <nav
            aria-label="Primary"
            className="hidden items-center gap-1.5 rounded-full border border-white/10 bg-black/80 p-1.5 backdrop-blur-xl shadow-[0_10px_30px_-10px_rgba(0,0,0,0.9)] lg:flex"
          >
            {links.map((l) => {
              const active = pathname === l.href || (l.href !== "/" && pathname.startsWith(l.href));
              return (
                <Link
                  key={l.href}
                  href={l.href}
                  aria-current={active ? "page" : undefined}
                  className={`rounded-full px-4 py-2 text-xs font-semibold uppercase tracking-wider transition-all duration-300 ${
                    active
                      ? "bg-[#dfb74a] text-black font-bold shadow-[0_0_15px_rgba(223,183,74,0.3)]"
                      : "text-neutral-300 hover:text-white hover:bg-white/5"
                  }`}
                >
                  {l.label}
                </Link>
              );
            })}
          </nav>

          <div className="flex items-center gap-2.5 sm:gap-3.5">
            <button
              onClick={openSearch}
              aria-label="Open search"
              className="flex size-11 items-center justify-center rounded-full border border-transparent text-foreground/85 transition-all duration-300 hover:border-gold/30 hover:bg-gold/10 hover:text-gold-light active:scale-95"
            >
              <Search className="size-4 sm:size-5" strokeWidth={1.5} />
            </button>

            {customer === undefined && (
              <span
                aria-hidden
                className="hidden size-11 animate-pulse rounded-full bg-white/5 sm:block"
              />
            )}

            {customer === null && (
              <>
                <Link
                  href="/login"
                  className="hidden items-center gap-2 rounded-full px-4 py-2 text-sm font-medium text-foreground/85 transition-colors hover:text-gold-light sm:inline-flex"
                >
                  <LogIn aria-hidden className="size-4" strokeWidth={1.75} />
                  Sign in
                </Link>
                <Button
                  href="/register"
                  size="sm"
                  arrow
                  className="hidden sm:inline-flex shadow-[0_0_25px_-5px_rgba(212,175,55,0.4)]"
                >
                  Get Your Card
                </Button>
              </>
            )}

            {customer && (
              <>
                <Button
                  href="/account/card"
                  size="sm"
                  variant="outline"
                  className="hidden md:inline-flex"
                >
                  My Card
                </Button>
                <div className="hidden sm:block">
                  <UserMenu profile={customer} />
                </div>
              </>
            )}

            <button
              onClick={() => setMenu(true)}
              aria-label="Open menu"
              aria-expanded={menu}
              className="flex size-11 items-center justify-center rounded-full border border-line text-foreground/85 transition-colors hover:border-gold hover:bg-gold/10 hover:text-gold-light lg:hidden"
            >
              <Menu className="size-5" strokeWidth={1.5} />
            </button>
          </div>
        </div>
      </header>

      {/* Luxury Mobile Slide-out Drawer */}
      <AnimatePresence>
        {menu && (
          <>
            <motion.div
              key="scrim"
              className="fixed inset-0 z-[60] bg-black/80 backdrop-blur-md lg:hidden"
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              exit={{ opacity: 0 }}
              onClick={() => setMenu(false)}
            />
            <motion.aside
              key="drawer"
              role="dialog"
              aria-modal="true"
              aria-label="Menu"
              className="fixed inset-y-0 right-0 z-[70] flex w-[min(88vw,400px)] flex-col border-l border-gold/30 bg-[#0c0a08] p-8 shadow-2xl lg:hidden"
              initial={{ x: "100%" }}
              animate={{ x: 0 }}
              exit={{ x: "100%" }}
              transition={{ duration: 0.45, ease: [0.22, 1, 0.36, 1] }}
            >
              <div className="flex items-center justify-between border-b border-line pb-6">
                <Logo compact />
                <button
                  onClick={() => setMenu(false)}
                  aria-label="Close menu"
                  className="flex size-11 items-center justify-center rounded-full border border-line-strong text-foreground transition-colors hover:border-gold hover:text-gold"
                >
                  <X className="size-5" strokeWidth={1.5} />
                </button>
              </div>

              {customer && (
                <div className="mt-6 rounded-2xl border border-gold/20 bg-gold/[0.04] p-4">
                  <div className="flex items-center gap-3">
                    <Avatar profile={customer} className="size-11" />
                    <div className="min-w-0">
                      <p className="truncate text-sm font-semibold">{displayName(customer)}</p>
                      <p className="truncate text-xs text-muted">{customer.email}</p>
                    </div>
                  </div>
                  <ul className="mt-4 grid grid-cols-2 gap-2">
                    {ACCOUNT_LINKS.map(({ href, label, icon: Icon }) => (
                      <li key={href}>
                        <Link
                          href={href}
                          onClick={() => setMenu(false)}
                          className="flex items-center gap-2 rounded-xl border border-line px-3 py-2.5 text-xs font-medium text-foreground/85 transition-colors hover:border-gold/50 hover:text-gold-light"
                        >
                          <Icon aria-hidden className="size-3.5 shrink-0 text-gold" />
                          {label}
                        </Link>
                      </li>
                    ))}
                  </ul>
                </div>
              )}

              <nav
                aria-label="Mobile"
                className="mt-6 flex flex-1 flex-col justify-start overflow-y-auto"
              >
                {[...links, { href: "/contact", label: "Contact" }].map((l, i) => (
                  <motion.div
                    key={l.href}
                    initial={{ opacity: 0, x: 25 }}
                    animate={{ opacity: 1, x: 0 }}
                    transition={{ delay: 0.1 + i * 0.05, duration: 0.4 }}
                  >
                    <Link
                      href={l.href}
                      onClick={() => setMenu(false)}
                      className="block border-b border-line/60 py-4 font-serif text-2xl font-light text-foreground transition-colors hover:text-gold-light"
                    >
                      {l.label}
                    </Link>
                  </motion.div>
                ))}
              </nav>

              <div className="mt-8 border-t border-line/60 pt-6">
                {customer ? (
                  <button
                    type="button"
                    onClick={() => void signOutAndLeave("/")}
                    className="flex h-14 w-full items-center justify-center gap-2 rounded-full border border-line-strong text-[13px] font-semibold uppercase tracking-[0.16em] text-foreground transition-colors hover:border-gold hover:text-gold-light"
                  >
                    <LogOut aria-hidden className="size-4" />
                    Sign out
                  </button>
                ) : (
                  <div className="grid gap-3">
                    <Button href="/login" size="lg" variant="outline" className="w-full">
                      Sign in
                    </Button>
                    <Button href="/register" size="lg" arrow className="w-full">
                      Get Your Card
                    </Button>
                  </div>
                )}
                <p className="mt-4 text-center text-xs text-muted">
                  The Private Discovery Club of Sri Lanka
                </p>
              </div>
            </motion.aside>
          </>
        )}
      </AnimatePresence>
    </>
  );
}
