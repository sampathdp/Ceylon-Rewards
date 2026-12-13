import type { CSSProperties, ReactNode } from "react";
import type { LucideIcon } from "lucide-react";
import { ArrowUpRight } from "lucide-react";
import Link from "@/admin/components/ui/Link";

/** Chart/accent palette, theme-aware through the admin tokens. */
export const C = {
  gold: "var(--ac-bright)",
  green: "var(--ok)",
  amber: "var(--warn)",
  red: "var(--bad)",
  blue: "var(--info)",
  violet: "var(--violet)",
  teal: "var(--teal)",
  grey: "var(--tx-3)",
} as const;
export type ToneKey = keyof typeof C;
export const CATEGORICAL = [C.gold, C.blue, C.teal, C.violet, C.amber, C.green, C.red, C.grey];

export function Card({
  children,
  className = "",
  style,
  pad = "p-5",
}: {
  children: ReactNode;
  className?: string;
  style?: CSSProperties;
  pad?: string;
}) {
  return (
    <div
      className={`adm-card rounded-2xl border border-[var(--line)] bg-[var(--bg-1)] shadow-[var(--sh-1)] ${pad} ${className}`}
      style={style}
    >
      {children}
    </div>
  );
}

/** Card with a title row (title, optional sub line, optional right-side slot). */
export function Panel({
  title,
  sub,
  right,
  children,
  className = "",
}: {
  title: string;
  sub?: ReactNode;
  right?: ReactNode;
  children: ReactNode;
  className?: string;
}) {
  return (
    <Card pad="p-[18px]" className={className}>
      <div className="mb-3.5 flex items-start justify-between gap-3">
        <div className="min-w-0">
          <h2 className="text-sm font-semibold">{title}</h2>
          {sub && <p className="mt-0.5 text-[11.5px] text-[var(--tx-2)]">{sub}</p>}
        </div>
        {right}
      </div>
      {children}
    </Card>
  );
}

/** KPI tile: label + icon, big tabular figure, note line with an optional visual on the right. */
export function Kpi({
  icon: Icon,
  label,
  value,
  tone = "gold",
  note,
  visual,
  href,
}: {
  icon: LucideIcon;
  label: string;
  value: string | number;
  tone?: ToneKey;
  note?: ReactNode;
  visual?: ReactNode;
  /** Makes the tile a link to the list behind the figure. */
  href?: string;
}) {
  const body = (
    <>
      <div className="flex items-center justify-between gap-2">
        <p className="text-[12px] text-[var(--tx-2)]">{label}</p>
        <span className="flex items-center gap-1" style={{ color: C[tone] }}>
          {href && (
            <ArrowUpRight
              className="size-3.5 text-[var(--tx-3)] opacity-0 transition group-hover:opacity-100"
              aria-hidden
            />
          )}
          <Icon className="size-[18px]" aria-hidden />
        </span>
      </div>
      <p className="num mb-1.5 mt-2 text-[24px] font-bold leading-tight tracking-[-0.01em]">
        {typeof value === "number" ? value.toLocaleString("en-LK") : value}
      </p>
      <div className="flex min-h-[30px] items-end justify-between gap-2">
        <div className="text-[11.5px] text-[var(--tx-2)]">{note}</div>
        {visual}
      </div>
    </>
  );

  const shell =
    "adm-card group block rounded-2xl border border-[var(--line)] bg-[var(--bg-1)] p-4 shadow-[var(--sh-1)] transition duration-200";
  return href ? (
    <Link
      href={href}
      prefetch={false}
      className={`${shell} hover:-translate-y-0.5 hover:border-[var(--ac-line)]`}
    >
      {body}
    </Link>
  ) : (
    <div className={shell}>{body}</div>
  );
}

export function Legend({ items }: { items: { label: string; color: string }[] }) {
  return (
    <div className="flex flex-wrap gap-3 text-[11.5px]">
      {items.map((i) => (
        <span key={i.label} className="flex items-center gap-1 text-[var(--tx-2)]">
          <span className="size-[9px] rounded-[2px]" style={{ background: i.color }} aria-hidden />
          {i.label}
        </span>
      ))}
    </div>
  );
}

export function Empty({ text = "No data yet" }: { text?: string }) {
  return <p className="py-7 text-center text-[12.5px] text-[var(--tx-3)]">{text}</p>;
}

/** Section divider label between dashboard rows. */
export function Eyebrow({ children }: { children: ReactNode }) {
  return <p className="eyebrow mb-3 mt-2">{children}</p>;
}
