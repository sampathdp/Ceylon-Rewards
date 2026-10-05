import { STATUS, TONE_CLASS } from "@/lib/account/format";
import type { MembershipStatus } from "@/lib/account/types";

export function StatusBadge({ status }: { status: MembershipStatus }) {
  const s = STATUS[status];
  return (
    <span
      className={`inline-flex items-center rounded-full border px-3.5 py-1 text-[11px] font-semibold uppercase tracking-[0.18em] ${TONE_CLASS[s.tone]}`}
    >
      {s.label}
    </span>
  );
}
