"use client";

import { LogOut, Menu } from "lucide-react";
import { logoutAction } from "@/admin/lib/auth/actions";

type Props = { user: { name: string; email: string }; onMenu: () => void };

/** Top navigation. Search and notifications land with later phases. */
export function Topbar({ user, onMenu }: Props) {
  return (
    <header className="flex h-14 items-center gap-3 border-b border-border bg-surface px-4 sm:px-6">
      <button
        type="button"
        onClick={onMenu}
        aria-label="Open navigation"
        className="rounded-md p-2 text-muted hover:bg-elevated hover:text-foreground lg:hidden"
      >
        <Menu className="size-5" aria-hidden />
      </button>
      <div className="flex-1" />
      <div className="text-right leading-tight">
        <p className="text-sm font-medium">{user.name}</p>
        <p className="text-xs text-muted">{user.email}</p>
      </div>
      <form action={logoutAction}>
        <button
          type="submit"
          aria-label="Sign out"
          title="Sign out"
          className="rounded-md p-2 text-muted hover:bg-elevated hover:text-foreground"
        >
          <LogOut className="size-5" aria-hidden />
        </button>
      </form>
    </header>
  );
}
