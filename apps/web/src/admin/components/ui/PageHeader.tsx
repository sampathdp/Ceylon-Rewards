"use client";

import type { ReactNode } from "react";
import type { LucideIcon } from "lucide-react";
import { usePathname } from "next/navigation";
import { activeHref, navigation } from "@/admin/config/navigation";
import { adminRoute } from "@/admin/lib/paths";

type Props = {
  title: string;
  description?: ReactNode;
  actions?: ReactNode;
  /** Defaults to the icon of the sidebar entry this page belongs to. */
  icon?: LucideIcon;
  /** Defaults to "Section · Page" from the sidebar. */
  crumbs?: ReactNode;
};

/**
 * Page title block: icon tile, eyebrow breadcrumb, title, one-line description, actions on the right.
 * Icon and breadcrumb come from the navigation config, so every page gets them without wiring.
 */
export function PageHeader({ title, description, actions, icon, crumbs }: Props) {
  const pathname = adminRoute(usePathname());
  const href = activeHref(pathname);
  const section = navigation.find((s) => s.items.some((i) => i.href === href));
  const item = section?.items.find((i) => i.href === href);
  const Icon = icon ?? item?.icon;
  const trail =
    crumbs ??
    (section && item
      ? item.label === title
        ? section.title
        : `${section.title} · ${item.label}`
      : undefined);

  return (
    <div className="mb-5 flex flex-wrap items-start justify-between gap-4">
      <div className="flex min-w-0 items-start gap-3">
        {Icon && (
          <span className="grid size-[42px] shrink-0 place-items-center rounded-xl border border-[var(--ac-line)] bg-[var(--ac-dim)] text-[var(--ac-bright)]">
            <Icon className="size-[22px]" aria-hidden />
          </span>
        )}
        <div className="min-w-0">
          {trail && <p className="eyebrow mb-1">{trail}</p>}
          <h1 className="break-words text-[25px] font-semibold leading-tight tracking-[-0.02em]">
            {title}
          </h1>
          {description && (
            <div className="mt-1 max-w-2xl text-[13px] text-[var(--tx-2)]">{description}</div>
          )}
        </div>
      </div>
      {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
    </div>
  );
}
