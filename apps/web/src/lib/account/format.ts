import type { MembershipStatus } from "./types";

/** Dates are shown in Sri Lanka time, whatever the server or browser zone, so server and client render identically. */
export function formatDate(iso: string): string {
  return new Date(iso).toLocaleDateString("en-GB", {
    day: "numeric",
    month: "long",
    year: "numeric",
    timeZone: "Asia/Colombo",
  });
}

type Tone = "good" | "warn" | "bad" | "neutral";

export const STATUS: Record<MembershipStatus, { label: string; tone: Tone; message: string }> = {
  active: {
    label: "Active",
    tone: "good",
    message: "Your membership is active. Show your card at any partner to enjoy your privilege.",
  },
  pending: {
    label: "Pending",
    tone: "warn",
    message: "Your membership is waiting to be activated. We will let you know when it is ready.",
  },
  expired: {
    label: "Expired",
    tone: "bad",
    message:
      "Your membership has expired. Contact us to renew it and bring your card back to life.",
  },
  suspended: {
    label: "Suspended",
    tone: "bad",
    message:
      "Your membership is suspended, so your card cannot be used. Please contact us for details.",
  },
  cancelled: {
    label: "Cancelled",
    tone: "neutral",
    message: "This membership has ended. Contact us if you would like to join again.",
  },
};

export const TONE_CLASS: Record<Tone, string> = {
  good: "border-emerald-400/40 bg-emerald-400/10 text-emerald-200",
  warn: "border-gold/40 bg-gold/10 text-gold-light",
  bad: "border-red-400/40 bg-red-400/10 text-red-200",
  neutral: "border-line-strong bg-surface text-foreground/80",
};

/** Whether the card may show a QR for this status (the API enforces it; this only shapes the page). */
export const isUsable = (status: MembershipStatus): boolean => status === "active";

/** Error text for a failed form submit, preferring the API's own field messages. */
export function firstFieldError(
  errors: Record<string, string[]>,
  field: string,
): string | undefined {
  return errors[field]?.[0];
}
