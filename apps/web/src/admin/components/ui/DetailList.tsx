import type { ReactNode } from "react";

/** Label/value pairs for a detail page: quiet rows, label left, value right-weighted. */
export function DetailList({ items }: { items: [string, ReactNode][] }) {
  return (
    <dl className="adm-card max-w-3xl overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--bg-1)] px-5 text-[13px]">
      {items.map(([label, value]) => (
        <div
          key={label}
          className="grid gap-1 border-b border-[var(--line-soft)] py-3 last:border-0 sm:grid-cols-[180px_minmax(0,1fr)] sm:gap-5"
        >
          <dt className="text-[12.5px] text-[var(--tx-2)]">{label}</dt>
          <dd className="min-w-0 break-words font-semibold text-[var(--tx-0)]">{value}</dd>
        </div>
      ))}
    </dl>
  );
}
