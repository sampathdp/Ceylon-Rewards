/* Plain-SVG charts for the admin panel: no chart library, theme colours from CSS variables. */
import { Empty } from "@/admin/components/ui/Card";

const pct = (a: number, b: number) => (b > 0 ? (a / b) * 100 : 0);

/** Donut with a centre figure and a legend listing each slice's share. */
export function Donut({
  data,
  size = 150,
  thickness = 20,
  center,
  centerLabel,
}: {
  data: { label: string; value: number; color: string }[];
  size?: number;
  thickness?: number;
  center?: string | number;
  centerLabel?: string;
}) {
  const slices = data.filter((d) => d.value > 0);
  const total = slices.reduce((a, d) => a + d.value, 0);
  if (!total) return <Empty />;
  const R = size / 2;
  const r = R - thickness / 2;
  const circ = 2 * Math.PI * r;
  const arcs = slices.map((d, i) => {
    const len = (d.value / total) * circ;
    const off = slices.slice(0, i).reduce((a, s) => a + (s.value / total) * circ, 0);
    return { ...d, len, off };
  });

  return (
    <div className="flex flex-wrap items-center gap-5">
      <div className="relative shrink-0" style={{ width: size, height: size }}>
        <svg
          width={size}
          height={size}
          className="-rotate-90"
          role="img"
          aria-label="Distribution chart"
        >
          <circle cx={R} cy={R} r={r} fill="none" stroke="var(--bg-3)" strokeWidth={thickness} />
          {arcs.map(({ len, off, ...d }) => (
            <circle
              key={d.label}
              cx={R}
              cy={R}
              r={r}
              fill="none"
              stroke={d.color}
              strokeWidth={thickness}
              strokeDasharray={`${len} ${circ - len}`}
              strokeDashoffset={-off}
            >
              <title>{`${d.label}: ${d.value.toLocaleString("en-LK")}`}</title>
            </circle>
          ))}
        </svg>
        {center !== undefined && (
          <div className="absolute inset-0 grid place-content-center text-center">
            <span className="num text-[22px] font-bold leading-none">{center}</span>
            {centerLabel && (
              <span className="mt-1 text-[10.5px] text-[var(--tx-2)]">{centerLabel}</span>
            )}
          </div>
        )}
      </div>
      <ul className="flex min-w-36 flex-1 flex-col gap-2">
        {slices.map((d) => (
          <li key={d.label} className="flex items-center gap-2 text-[12.5px]">
            <span
              className="size-[9px] shrink-0 rounded-[2px]"
              style={{ background: d.color }}
              aria-hidden
            />
            <span className="flex-1 truncate capitalize text-[var(--tx-1)]">{d.label}</span>
            <span className="num text-[var(--tx-2)]">
              {d.value.toLocaleString("en-LK")} · {Math.round(pct(d.value, total))}%
            </span>
          </li>
        ))}
      </ul>
    </div>
  );
}

/** Three-quarter radial gauge for a percentage. */
export function Gauge({
  value,
  color = "var(--ac)",
  label,
  size = 124,
}: {
  value: number;
  color?: string;
  label?: string;
  size?: number;
}) {
  const R = size / 2;
  const r = R - 10;
  const arc = 2 * Math.PI * r * 0.75;
  const clamped = Math.max(0, Math.min(100, value));
  const off = arc * (1 - clamped / 100);
  return (
    <div className="relative flex flex-col items-center">
      <svg
        width={size}
        height={size * 0.82}
        viewBox={`0 0 ${size} ${size * 0.86}`}
        className="rotate-[135deg]"
        role="img"
        aria-label={`${clamped.toFixed(0)}%${label ? ` — ${label}` : ""}`}
      >
        <circle
          cx={R}
          cy={R}
          r={r}
          fill="none"
          stroke="var(--bg-3)"
          strokeWidth="9"
          strokeDasharray={`${arc} ${2 * Math.PI * r}`}
          strokeLinecap="round"
        />
        <circle
          cx={R}
          cy={R}
          r={r}
          fill="none"
          stroke={color}
          strokeWidth="9"
          strokeDasharray={`${arc} ${2 * Math.PI * r}`}
          strokeDashoffset={off}
          strokeLinecap="round"
          style={{ transition: "stroke-dashoffset 1.2s var(--ease)" }}
        />
      </svg>
      <div className="absolute top-[42%] -translate-y-1/2 text-center">
        <div className="num text-[24px] font-bold leading-none">{Math.round(clamped)}%</div>
        {label && <div className="mt-1 text-[10.5px] text-[var(--tx-2)]">{label}</div>}
      </div>
    </div>
  );
}

/** Horizontal ranking bars: label, value, bar sized against the largest row. */
export function HBars({
  rows,
  color,
  format = (n: number) => n.toLocaleString("en-LK"),
}: {
  rows: { name: string; value: number; color?: string; sub?: string }[];
  color?: string;
  format?: (n: number) => string;
}) {
  if (!rows.length) return <Empty />;
  const max = Math.max(1, ...rows.map((r) => r.value));
  return (
    <div className="flex flex-col gap-[11px]">
      {rows.map((r) => (
        <div key={r.name}>
          <div className="mb-1 flex justify-between gap-2 text-[12.5px]">
            <span className="truncate text-[var(--tx-1)]">
              {r.name}
              {r.sub && <span className="text-[var(--tx-3)]"> · {r.sub}</span>}
            </span>
            <span className="num shrink-0 text-[var(--tx-2)]">{format(r.value)}</span>
          </div>
          <div className="h-2 overflow-hidden rounded-md bg-[var(--bg-3)]">
            <div
              className="h-full origin-left rounded-md [animation:adm-grow-w_1s_var(--ease)_both]"
              style={{
                width: `${pct(r.value, max)}%`,
                background: r.color ?? color ?? "var(--ac)",
              }}
            />
          </div>
        </div>
      ))}
    </div>
  );
}

/** One segmented bar showing how a whole splits, with a breakdown list under it. */
export function StackBar({ parts }: { parts: { label: string; value: number; color: string }[] }) {
  const total = parts.reduce((a, p) => a + p.value, 0);
  if (!total) return <Empty />;
  return (
    <>
      <div className="flex h-3.5 gap-0.5 overflow-hidden rounded-md bg-[var(--bg-3)]">
        {parts
          .filter((p) => p.value > 0)
          .map((p) => (
            <div
              key={p.label}
              title={`${p.label}: ${p.value}`}
              style={{ width: `${pct(p.value, total)}%`, background: p.color }}
            />
          ))}
      </div>
      <ul className="mt-3.5 flex flex-col gap-[7px]">
        {parts.map((p) => (
          <li key={p.label} className="flex items-center justify-between text-[12.5px]">
            <span className="flex items-center gap-2 capitalize text-[var(--tx-1)]">
              <span
                className="size-[9px] rounded-[2px]"
                style={{ background: p.color }}
                aria-hidden
              />
              {p.label}
            </span>
            <span className="num text-[var(--tx-2)]">
              {p.value.toLocaleString("en-LK")} · {pct(p.value, total).toFixed(0)}%
            </span>
          </li>
        ))}
      </ul>
    </>
  );
}

/** Small ring for a KPI tile's visual slot. */
export function Ring({
  value,
  color = "var(--ac)",
  size = 30,
}: {
  value: number;
  color?: string;
  size?: number;
}) {
  const r = size / 2 - 3;
  const circ = 2 * Math.PI * r;
  const v = Math.max(0, Math.min(100, value));
  return (
    <svg width={size} height={size} className="-rotate-90 shrink-0" aria-hidden>
      <circle cx={size / 2} cy={size / 2} r={r} fill="none" stroke="var(--bg-3)" strokeWidth="4" />
      <circle
        cx={size / 2}
        cy={size / 2}
        r={r}
        fill="none"
        stroke={color}
        strokeWidth="4"
        strokeLinecap="round"
        strokeDasharray={`${(v / 100) * circ} ${circ}`}
      />
    </svg>
  );
}
