import type { ReactNode } from "react";
import { ArrowLeft } from "lucide-react";
import Link from "@/admin/components/ui/Link";

/** "← All customers" link above a detail page. */
export function BackLink({ href, children }: { href: string; children: ReactNode }) {
  return (
    <Link
      href={href}
      className="mb-3 inline-flex items-center gap-1.5 text-[12px] font-medium text-[var(--tx-2)] transition-colors hover:text-[var(--ac-bright)]"
    >
      <ArrowLeft className="size-3.5" aria-hidden />
      {children}
    </Link>
  );
}

/** Row of headline figures separated by vertical rules (no boxes). */
export function StatStrip({ items }: { items: { label: string; value: ReactNode }[] }) {
  return (
    <div className="grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-y-4">
      {items.map((s, i) => (
        <div key={s.label} className={i ? "border-l border-[var(--line)] px-5" : "pr-5"}>
          <p className="mb-1 text-[11px] uppercase tracking-[0.06em] text-[var(--tx-2)]">
            {s.label}
          </p>
          <div className="text-[17px] font-bold text-[var(--tx-0)]">{s.value}</div>
        </div>
      ))}
    </div>
  );
}

export type DetailGroup = { title: string; items: [string, ReactNode][] };

/** Grouped label/value lists: gold group title, rows with label left and value right. */
export function DetailGroups({ groups }: { groups: DetailGroup[] }) {
  return (
    <div className="grid grid-cols-[repeat(auto-fit,minmax(280px,1fr))] gap-x-10 gap-y-6">
      {groups.map((g) => (
        <div key={g.title}>
          <h3 className="mb-1.5 text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ac-bright)]">
            {g.title}
          </h3>
          <dl>
            {g.items.map(([label, value]) => (
              <div
                key={label}
                className="flex items-baseline justify-between gap-4 border-b border-[var(--line-soft)] py-[7px]"
              >
                <dt className="shrink-0 text-[12.5px] text-[var(--tx-2)]">{label}</dt>
                <dd className="min-w-0 break-words text-right text-[13.5px] font-semibold text-[var(--tx-0)]">
                  {value}
                </dd>
              </div>
            ))}
          </dl>
        </div>
      ))}
    </div>
  );
}

export type TimelineEntry = {
  key: string;
  title: ReactNode;
  meta?: ReactNode;
  note?: ReactNode;
  tone?: string;
};

/** Vertical timeline: dot, title, small meta line, optional note. */
export function Timeline({ items, empty }: { items: TimelineEntry[]; empty: string }) {
  if (!items.length)
    return <p className="py-6 text-center text-[12.5px] text-[var(--tx-3)]">{empty}</p>;
  return (
    <ol className="relative ml-1.5 border-l border-[var(--line)]">
      {items.map((e) => (
        <li key={e.key} className="relative pb-4 pl-5 last:pb-0">
          <span
            className="absolute -left-[6px] top-1 size-[11px] rounded-full border-2 border-[var(--bg-1)]"
            style={{ background: e.tone ?? "var(--ac)" }}
            aria-hidden
          />
          <p className="text-[13px] font-semibold capitalize text-[var(--tx-0)]">{e.title}</p>
          {e.meta && <p className="mt-0.5 text-[11.5px] text-[var(--tx-2)]">{e.meta}</p>}
          {e.note && <p className="mt-1 text-[12.5px] text-[var(--tx-1)]">{e.note}</p>}
        </li>
      ))}
    </ol>
  );
}

/** Little chip-style link row under a page header ("View memberships", "Add offer", …). */
export function QuickLinks({ children }: { children: ReactNode }) {
  return <div className="mb-4 flex flex-wrap gap-2">{children}</div>;
}
