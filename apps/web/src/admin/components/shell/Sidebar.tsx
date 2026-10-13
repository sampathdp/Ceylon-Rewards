"use client";

import Link from "@/admin/components/ui/Link";
import { usePathname } from "next/navigation";
import { navigation } from "@/admin/config/navigation";
import { adminRoute } from "@/admin/lib/paths";

type Props = { allowedHrefs: string[]; open: boolean; onNavigate: () => void };

export function Sidebar({ allowedHrefs, open, onNavigate }: Props) {
  const pathname = adminRoute(usePathname());
  const allowed = new Set(allowedHrefs);

  const sections = navigation
    .map((s) => ({ ...s, items: s.items.filter((i) => i.enabled && allowed.has(i.href)) }))
    .filter((s) => s.items.length > 0);

  return (
    <aside
      className={`fixed inset-y-0 left-0 z-40 w-64 shrink-0 border-r border-border bg-surface transition-transform lg:static lg:translate-x-0 ${
        open ? "translate-x-0" : "-translate-x-full"
      }`}
    >
      <div className="flex h-14 items-center border-b border-border px-5 text-sm font-semibold tracking-wide">
        <span className="text-accent">Ceylon</span>&nbsp;Rewards
        <span className="ml-2 rounded bg-elevated px-1.5 py-0.5 text-[10px] uppercase text-muted">
          Admin
        </span>
      </div>
      <nav aria-label="Main" className="space-y-6 overflow-y-auto p-3">
        {sections.map((section) => (
          <div key={section.title}>
            <p className="px-2 pb-1 text-[11px] font-medium uppercase tracking-wider text-muted">
              {section.title}
            </p>
            <ul className="space-y-0.5">
              {section.items.map(({ href, label, icon: Icon }) => {
                const active = href === "/" ? pathname === "/" : pathname.startsWith(href);
                return (
                  <li key={href}>
                    <Link
                      href={href}
                      onClick={onNavigate}
                      aria-current={active ? "page" : undefined}
                      className={`flex items-center gap-3 rounded-md px-2 py-2 text-sm transition-colors ${
                        active
                          ? "bg-elevated text-foreground"
                          : "text-muted hover:bg-elevated hover:text-foreground"
                      }`}
                    >
                      <Icon className="size-4" aria-hidden />
                      {label}
                    </Link>
                  </li>
                );
              })}
            </ul>
          </div>
        ))}
      </nav>
    </aside>
  );
}
