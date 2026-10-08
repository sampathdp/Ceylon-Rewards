type Tone = "good" | "warn" | "bad" | "neutral" | "info";

const tones: Record<Tone, string> = {
  good: "bg-emerald-500/15 text-emerald-300",
  warn: "bg-amber-500/15 text-amber-300",
  bad: "bg-red-500/15 text-red-300",
  info: "bg-sky-500/15 text-sky-300",
  neutral: "bg-white/10 text-muted",
};

/** Status values across modules mapped to a tone. Unknown statuses fall back to neutral. */
const STATUS_TONE: Record<string, Tone> = {
  active: "good",
  published: "good",
  assigned: "good",
  success: "good",
  valid: "good",
  pending: "warn",
  draft: "warn",
  paused: "warn",
  unassigned: "info",
  suspended: "bad",
  blocked: "bad",
  lost: "bad",
  failed: "bad",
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

export function StatusBadge({ status, tone }: { status: string; tone?: Tone }) {
  return (
    <span
      className={`inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium capitalize ${tones[tone ?? toneFor(status)]}`}
    >
      {status.replace(/[_-]/g, " ")}
    </span>
  );
}
