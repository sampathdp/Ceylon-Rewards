type Tone = "good" | "warn" | "bad" | "neutral" | "info";

const tones: Record<Tone, { bg: string; fg: string }> = {
  good: { bg: "var(--ok-dim)", fg: "var(--ok)" },
  warn: { bg: "var(--warn-dim)", fg: "var(--warn)" },
  bad: { bg: "var(--bad-dim)", fg: "var(--bad)" },
  info: { bg: "var(--info-dim)", fg: "var(--info)" },
  neutral: { bg: "var(--bg-3)", fg: "var(--tx-1)" },
};

/** Status values across modules mapped to a tone. Unknown statuses fall back to neutral. */
const STATUS_TONE: Record<string, Tone> = {
  active: "good",
  approved: "good",
  published: "good",
  assigned: "good",
  success: "good",
  valid: "good",
  pending: "warn",
  submitted: "warn",
  additional_information_required: "warn",
  draft: "warn",
  paused: "warn",
  unassigned: "info",
  suspended: "bad",
  blocked: "bad",
  lost: "bad",
  failed: "bad",
  rejected: "bad",
  inactive_membership: "warn",
  card_not_active: "warn",
  not_found: "bad",
  rate_limited: "warn",
  malformed: "neutral",
  expired: "neutral",
  ended: "neutral",
  replaced: "neutral",
  cancelled: "neutral",
};

export function toneFor(status: string): Tone {
  return STATUS_TONE[status.toLowerCase()] ?? "neutral";
}

/** Pill with a status dot, tinted by tone. */
export function StatusBadge({ status, tone }: { status: string; tone?: Tone }) {
  const t = tones[tone ?? toneFor(status)];
  return (
    <span
      className="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11.5px] font-semibold capitalize"
      style={{ background: t.bg, color: t.fg }}
    >
      <span className="size-1.5 rounded-full" style={{ background: t.fg }} aria-hidden />
      {status.replace(/[_-]/g, " ")}
    </span>
  );
}
