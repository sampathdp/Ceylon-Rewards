"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useEffect, useState } from "react";
import { AnimatePresence, motion } from "motion/react";
import { Menu, Search, X } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { Logo } from "./Logo";
import { useSearch } from "@/components/search/SearchProvider";
import { site } from "@/lib/data/site";

export function Navbar() {
  const pathname = usePathname();
  const { open: openSearch } = useSearch();
  const [scrolled, setScrolled] = useState(false);
  const [menu, setMenu] = useState(false);

  useEffect(() => {
    const on = () => setScrolled(window.scrollY > 20);
    on();
    window.addEventListener("scroll", on, { passive: true });
    return () => window.removeEventListener("scroll", on);
  }, []);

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

            <Link
              href="/login"
              className="hidden rounded-full px-4 py-2 text-sm font-medium text-foreground/85 transition-colors hover:text-gold-light sm:inline-block"
            >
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

              <nav aria-label="Mobile" className="mt-8 flex flex-1 flex-col justify-start">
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
                <Button href="/register" size="lg" arrow className="w-full">
                  Get Your Card
                </Button>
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
