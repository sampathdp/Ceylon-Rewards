"use client";

import { useState } from "react";
import { usePathname } from "next/navigation";
import { ChevronDown, X } from "lucide-react";
import Link from "@/admin/components/ui/Link";
import { activeHref, navigation, type NavItem } from "@/admin/config/navigation";
import { adminRoute } from "@/admin/lib/paths";

type Props = { allowedHrefs: string[]; open: boolean; onNavigate: () => void };

function NavLink({
  item,
  active,
  onNavigate,
}: {
  item: NavItem;
  active: boolean;
  onNavigate: () => void;
}) {
  const Icon = item.icon;
  return (
    <Link
      href={item.href}
      onClick={onNavigate}
      aria-current={active ? "page" : undefined}
      className={`mt-0.5 flex items-center gap-2.5 rounded-lg border px-2.5 py-2 text-[13px] transition-colors duration-150 ${
        active
          ? "border-[var(--ac-line)] bg-[var(--ac-dim)] font-semibold text-[var(--ac-bright)]"
          : "border-transparent font-medium text-[var(--tx-1)] hover:bg-[var(--bg-2)] hover:text-[var(--tx-0)]"
      }`}
    >
      <Icon className={`size-[17px] shrink-0 ${active ? "" : "text-[var(--tx-2)]"}`} aria-hidden />
      <span className="flex-1 truncate">{item.label}</span>
    </Link>
  );
}

export function Sidebar({ allowedHrefs, open, onNavigate }: Props) {
  const pathname = adminRoute(usePathname());
  const allowed = new Set(allowedHrefs);
  const current = activeHref(pathname);

  const sections = navigation
    .map((s) => ({ ...s, items: s.items.filter((i) => i.enabled && allowed.has(i.href)) }))
    .filter((s) => s.items.length > 0);

  // Every section starts open; a click folds it. The section holding the current page never folds shut on navigation.
  const [collapsed, setCollapsed] = useState<Record<string, boolean>>({});

  return (
    <aside
      className={`adm-sb fixed inset-y-0 left-0 z-40 flex w-[248px] shrink-0 flex-col transition-transform duration-300 lg:translate-x-0 ${
        open ? "translate-x-0" : "-translate-x-full"
      }`}
    >
      <div className="flex min-h-[60px] items-center gap-3 border-b border-[var(--line)] px-4">
        {/* eslint-disable-next-line @next/next/no-img-element -- static export, small local asset */}
        <img
          src="/brand/logo.png"
          alt=""
          className="size-[34px] shrink-0 rounded-[9px] bg-black object-contain p-0.5"
        />
        <div className="min-w-0 flex-1 leading-tight">
          <p className="truncate text-[15px] font-extrabold tracking-tight">Ceylon Rewards</p>
          <p className="eyebrow !text-[9px] !text-[var(--ac)]">Admin workspace</p>
        </div>
        <button
          type="button"
          onClick={onNavigate}
          aria-label="Close navigation"
          className="rounded-lg p-2 text-[var(--tx-2)] hover:bg-[var(--bg-2)] hover:text-[var(--tx-0)] lg:hidden"
        >
          <X className="size-5" aria-hidden />
        </button>
      </div>

      <nav aria-label="Main" className="flex-1 overflow-y-auto px-2.5 pb-6 pt-2.5">
        {sections.map((section, index) => {
          const holdsCurrent = section.items.some((i) => i.href === current);
          const isOpen = holdsCurrent || !collapsed[section.title];
          return (
            <div key={section.title} className={index ? "mt-2" : ""}>
              <button
                type="button"
                aria-expanded={isOpen}
                onClick={() => setCollapsed((c) => ({ ...c, [section.title]: isOpen }))}
                className="flex w-full items-center justify-between px-2.5 py-[7px] text-[var(--tx-2)] hover:text-[var(--tx-1)]"
              >
                <span className="eyebrow !text-[10px]">{section.title}</span>
                <ChevronDown
                  className={`size-[13px] transition-transform duration-200 ${isOpen ? "" : "-rotate-90"}`}
                  aria-hidden
                />
              </button>
              <div
                className="grid transition-[grid-template-rows] duration-300"
                style={{ gridTemplateRows: isOpen ? "1fr" : "0fr" }}
              >
                <div className="overflow-hidden" inert={!isOpen}>
                  {section.items.map((item) => (
                    <NavLink
                      key={item.href}
                      item={item}
                      active={item.href === current}
                      onNavigate={onNavigate}
                    />
                  ))}
                </div>
              </div>
            </div>
          );
        })}
      </nav>

      <div className="flex items-center gap-2 border-t border-[var(--line)] px-4 py-3 text-[11px] text-[var(--tx-3)]">
        <span className="size-1.5 rounded-full bg-[var(--ok)]" aria-hidden />
        Staff workspace · secure session
      </div>
    </aside>
  );
}
