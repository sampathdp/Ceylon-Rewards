"use client";

import { KeyRound, LogOut, Menu, Moon, Sun } from "lucide-react";
import { usePathname } from "next/navigation";
import Link from "@/admin/components/ui/Link";
import { logoutAction } from "@/admin/lib/auth/actions";
import { activeHref, navigation } from "@/admin/config/navigation";
import { adminRoute } from "@/admin/lib/paths";
import { setTheme, useAdminTheme } from "@/admin/lib/theme";

type Props = { user: { name: string; email: string }; onMenu: () => void };

const iconButton =
  "grid size-9 place-items-center rounded-lg border border-[var(--line)] bg-[var(--bg-2)] text-[var(--tx-1)] transition-colors hover:bg-[var(--bg-3)] hover:text-[var(--tx-0)]";

export function ThemeToggle() {
  const theme = useAdminTheme();
  const dark = theme === "dark";
  const label = dark ? "Switch to light mode" : "Switch to dark mode";
  return (
    <button
      type="button"
      className={iconButton}
      onClick={() => setTheme(dark ? "light" : "dark")}
      title={label}
      aria-label={label}
    >
      {dark ? (
        <Sun className="size-[18px]" aria-hidden />
      ) : (
        <Moon className="size-[18px]" aria-hidden />
      )}
    </button>
  );
}

function initials(name: string): string {
  const parts = name.trim().split(/\s+/).filter(Boolean);
  return (
    ((parts[0]?.[0] ?? "") + (parts.length > 1 ? parts[parts.length - 1][0] : "")).toUpperCase() ||
    "?"
  );
}

export function Topbar({ user, onMenu }: Props) {
  const pathname = adminRoute(usePathname());
  const href = activeHref(pathname);
  const section = navigation.find((s) => s.items.some((i) => i.href === href));
  const item = section?.items.find((i) => i.href === href);

  return (
    <header className="adm-top sticky top-0 z-20 flex h-[60px] items-center gap-3 px-4 backdrop-blur-md sm:px-5">
      <button
        type="button"
        onClick={onMenu}
        aria-label="Open navigation"
        className={`${iconButton} lg:hidden`}
      >
        <Menu className="size-[18px]" aria-hidden />
      </button>
      <div className="min-w-0 flex-1">
        <p className="eyebrow truncate !text-[10px]">{section?.title ?? "Workspace"}</p>
        <p className="truncate text-sm font-semibold">{item?.label ?? "Workspace"}</p>
      </div>
      <ThemeToggle />
      <div className="flex items-center gap-2 border-l border-[var(--line)] pl-3">
        <span
          className="grid size-[34px] shrink-0 place-items-center rounded-full bg-[linear-gradient(135deg,var(--ac),var(--ac-bright))] text-[12.5px] font-bold text-[var(--on-ac)]"
          aria-hidden
        >
          {initials(user.name)}
        </span>
        <div className="hidden max-w-44 leading-tight sm:block">
          <p className="truncate text-[13px] font-semibold">{user.name}</p>
          <p className="truncate text-[11px] text-[var(--tx-2)]">{user.email}</p>
        </div>
        <Link
          href="/account/password"
          aria-label="Change password"
          title="Change password"
          className={`${iconButton} ml-1`}
        >
          <KeyRound className="size-[18px]" aria-hidden />
        </Link>
        <form action={logoutAction}>
          <button type="submit" aria-label="Sign out" title="Sign out" className={iconButton}>
            <LogOut className="size-[18px]" aria-hidden />
          </button>
        </form>
      </div>
    </header>
  );
}
