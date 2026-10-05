"use client";

import { createContext, useCallback, useContext, useMemo, useState, type ReactNode } from "react";
import dynamic from "next/dynamic";

type Ctx = { open: () => void; close: () => void; isOpen: boolean };
const SearchCtx = createContext<Ctx | null>(null);

const SearchOverlay = dynamic(() => import("./SearchOverlay").then((m) => m.SearchOverlay), {
  ssr: false,
});

export function SearchProvider({ children }: { children: ReactNode }) {
  const [isOpen, setOpen] = useState(false);
  const open = useCallback(() => setOpen(true), []);
  const close = useCallback(() => setOpen(false), []);
  const value = useMemo(() => ({ open, close, isOpen }), [open, close, isOpen]);
  return (
    <SearchCtx.Provider value={value}>
      {children}
      {isOpen && <SearchOverlay onClose={close} />}
    </SearchCtx.Provider>
  );
}

export function useSearch() {
  const ctx = useContext(SearchCtx);
  if (!ctx) throw new Error("useSearch must be used within SearchProvider");
  return ctx;
}
