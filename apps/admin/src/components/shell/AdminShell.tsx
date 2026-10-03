"use client";

import { useState } from "react";
import { Sidebar } from "./Sidebar";
import { Topbar } from "./Topbar";

type Props = {
  /** Hrefs the user may see, computed on the server from their permissions. */
  allowedHrefs: string[];
  user: { name: string; email: string };
  children: React.ReactNode;
};

export function AdminShell({ allowedHrefs, user, children }: Props) {
  const [open, setOpen] = useState(false);

  return (
    <div className="flex min-h-dvh">
      <Sidebar allowedHrefs={allowedHrefs} open={open} onNavigate={() => setOpen(false)} />
      {open && (
        <button
          type="button"
          aria-label="Close navigation"
          className="fixed inset-0 z-30 bg-black/60 lg:hidden"
          onClick={() => setOpen(false)}
        />
      )}
      <div className="flex min-w-0 flex-1 flex-col">
        <Topbar user={user} onMenu={() => setOpen(true)} />
        <main className="flex-1 p-4 sm:p-6">{children}</main>
      </div>
    </div>
  );
}
