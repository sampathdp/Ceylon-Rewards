"use client";

import { KeyRound, LogOut, Menu } from "lucide-react";
import Link from "@/admin/components/ui/Link";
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
      <Link
        href="/account/password"
        aria-label="Change password"
        title="Change password"
        className="rounded-md p-2 text-muted hover:bg-elevated hover:text-foreground"
      >
        <KeyRound className="size-5" aria-hidden />
      </Link>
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
