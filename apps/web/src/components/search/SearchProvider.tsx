"use client";

import { createContext, useCallback, useContext, useMemo, useState, type ReactNode } from "react";
import dynamic from "next/dynamic";

export type SearchItem = {
  slug: string;
  name: string;
  category: string;
  location: string;
  district: string;
  discount: number;
  tags: string[];
  coverImage: string;
};

type Ctx = { open: () => void; close: () => void; isOpen: boolean };
const SearchCtx = createContext<Ctx | null>(null);

const SearchOverlay = dynamic(() => import("./SearchOverlay").then((m) => m.SearchOverlay), {
  ssr: false,
});

export function SearchProvider({ items, children }: { items: SearchItem[]; children: ReactNode }) {
  const [isOpen, setOpen] = useState(false);
  const open = useCallback(() => setOpen(true), []);
  const close = useCallback(() => setOpen(false), []);
  const value = useMemo(() => ({ open, close, isOpen }), [open, close, isOpen]);
  return (
    <SearchCtx.Provider value={value}>
      {children}
      {isOpen && <SearchOverlay items={items} onClose={close} />}
    </SearchCtx.Provider>
  );
}

export function useSearch() {
  const ctx = useContext(SearchCtx);
  if (!ctx) throw new Error("useSearch must be used within SearchProvider");
  return ctx;
}
