"use client";

import { useState } from "react";
import { Sidebar } from "./Sidebar";
import { Topbar } from "./Topbar";

type Props = {
  /** Hrefs the user may see, computed from their permissions. */
  allowedHrefs: string[];
  user: { name: string; email: string };
  children: React.ReactNode;
};

export function AdminShell({ allowedHrefs, user, children }: Props) {
  const [open, setOpen] = useState(false);

  return (
    <div className="flex min-h-dvh">
      <a
        href="#admin-main"
        className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-accent focus:px-4 focus:py-2 focus:text-[var(--on-ac)]"
      >
        Skip to content
      </a>
      <Sidebar allowedHrefs={allowedHrefs} open={open} onNavigate={() => setOpen(false)} />
      {open && (
        <button
          type="button"
          aria-label="Close navigation"
          className="fixed inset-0 z-30 bg-black/50 lg:hidden"
          onClick={() => setOpen(false)}
        />
      )}
      <div className="flex min-w-0 flex-1 flex-col lg:pl-[248px]">
        <Topbar user={user} onMenu={() => setOpen(true)} />
        <main
          id="admin-main"
          className="adm-fade-in mx-auto w-full max-w-[1600px] flex-1 px-4 py-6 sm:px-6 lg:px-7"
        >
          {children}
        </main>
      </div>
    </div>
  );
}
