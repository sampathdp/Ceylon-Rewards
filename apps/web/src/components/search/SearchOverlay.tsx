"use client";

import Image from "next/image";
import Link from "next/link";
import { useEffect, useMemo, useRef, useState } from "react";
import { AnimatePresence, motion } from "motion/react";
import { ArrowUpRight, Search, X } from "lucide-react";
import type { SearchItem } from "./SearchProvider";

const popular = ["Restaurants", "Colombo", "Galle", "Spa", "Hotels", "Weekend stays"];

export function SearchOverlay({ items, onClose }: { items: SearchItem[]; onClose: () => void }) {
  const [query, setQuery] = useState("");
  const [debounced, setDebounced] = useState("");
  const inputRef = useRef<HTMLInputElement>(null);
  const panelRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    inputRef.current?.focus();
    const prev = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") onClose();
      if (e.key === "Tab" && panelRef.current) {
        const f = panelRef.current.querySelectorAll<HTMLElement>("a,button,input");
        if (!f.length) return;
        const first = f[0],
          last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    };
    window.addEventListener("keydown", onKey);
    return () => {
      document.body.style.overflow = prev;
      window.removeEventListener("keydown", onKey);
    };
  }, [onClose]);

  useEffect(() => {
    const t = setTimeout(() => setDebounced(query.trim().toLowerCase()), 180);
    return () => clearTimeout(t);
  }, [query]);

  const current = query.trim().toLowerCase();
  const searching = current !== debounced;

  const results = useMemo(() => {
    if (!debounced) return [];
    return items.filter((p) =>
      [p.name, p.category, p.location, p.district, ...p.tags].some((s) =>
        s.toLowerCase().includes(debounced),
      ),
    );
  }, [debounced, items]);

  return (
    <motion.div
      ref={panelRef}
      role="dialog"
      aria-modal="true"
      aria-label="Search Ceylon Rewards"
      className="fixed inset-0 z-[100] overflow-y-auto bg-[#0a0908]/95 backdrop-blur-2xl"
      initial={{ opacity: 0 }}
      animate={{ opacity: 1 }}
      transition={{ duration: 0.25 }}
    >
      <div className="mx-auto max-w-4xl px-5 pb-24 pt-6 sm:px-8 sm:pt-10">
        <div className="flex justify-end">
          <button
            onClick={onClose}
            aria-label="Close search"
            className="flex size-12 items-center justify-center rounded-full border border-line-strong text-gold-light transition-colors hover:bg-gold/10"
          >
            <X className="size-5" strokeWidth={1.5} />
          </button>
        </div>

        <p className="mt-6 text-[11px] font-semibold uppercase tracking-[0.32em] text-gold">
          Search
        </p>
        <h2 className="mt-3 font-serif text-4xl font-medium sm:text-6xl">
          Where would you like to <em className="text-gold-gradient">discover?</em>
        </h2>

        <label className="mt-10 flex items-center gap-4 border-b border-line-strong pb-4 focus-within:border-gold">
          <Search aria-hidden className="size-6 shrink-0 text-gold" strokeWidth={1.5} />
          <span className="sr-only">Search partners, places or experiences</span>
          <input
            ref={inputRef}
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder="Search partners, places or experiences"
            className="w-full bg-transparent text-xl outline-none placeholder:text-muted/70 sm:text-2xl"
            autoComplete="off"
          />
        </label>

        {!current && (
          <div className="mt-10">
            <p className="mb-4 text-xs uppercase tracking-[0.24em] text-muted">Popular searches</p>
            <div className="flex flex-wrap gap-3">
              {popular.map((p) => (
                <button
                  key={p}
                  onClick={() => setQuery(p)}
                  className="rounded-full border border-line px-5 py-2.5 text-sm text-foreground/90 transition-colors hover:border-gold hover:bg-gold/10"
                >
                  {p}
                </button>
              ))}
            </div>
          </div>
        )}

        {searching && (
          <div role="status" aria-label="Searching" className="mt-10 space-y-3">
            {[0, 1, 2].map((i) => (
              <div key={i} className="skeleton h-20 rounded-2xl" />
            ))}
          </div>
        )}

        {!searching && current && (
          <div className="mt-10" aria-live="polite">
            <p className="mb-4 text-xs uppercase tracking-[0.24em] text-muted">
              {results.length} {results.length === 1 ? "result" : "results"}
            </p>
            {results.length === 0 ? (
              <div className="rounded-3xl border border-dashed border-line-strong p-10 text-center">
                <p className="font-serif text-3xl">No places matched your search.</p>
                <p className="mt-2 text-muted">Try another category or location.</p>
              </div>
            ) : (
              <ul className="space-y-3">
                <AnimatePresence>
                  {results.slice(0, 8).map((p, i) => (
                    <motion.li
                      key={p.slug}
                      initial={{ opacity: 0, y: 12 }}
                      animate={{ opacity: 1, y: 0 }}
                      transition={{ delay: i * 0.04, duration: 0.4, ease: [0.22, 1, 0.36, 1] }}
                    >
                      <Link
                        href={`/partners/${p.slug}`}
                        onClick={onClose}
                        className="group flex items-center gap-5 rounded-2xl border border-line bg-surface/60 p-3 transition-colors hover:border-line-strong hover:bg-elevated"
                      >
                        <div className="relative size-16 shrink-0 overflow-hidden rounded-xl">
                          <Image
                            src={p.coverImage}
                            alt=""
                            fill
                            sizes="64px"
                            className="object-cover"
                          />
                        </div>
                        <div className="min-w-0 flex-1">
                          <p className="truncate text-lg font-semibold">{p.name}</p>
                          <p className="truncate text-sm capitalize text-muted">
                            {p.category} · {p.location}
                          </p>
                        </div>
                        <span className="text-sm font-semibold text-gold-light">
                          {p.discount}% off
                        </span>
                        <ArrowUpRight
                          aria-hidden
                          className="size-5 text-gold transition-transform group-hover:-translate-y-0.5 group-hover:translate-x-0.5"
                          strokeWidth={1.5}
                        />
                      </Link>
                    </motion.li>
                  ))}
                </AnimatePresence>
              </ul>
            )}
          </div>
        )}
      </div>
    </motion.div>
  );
}
