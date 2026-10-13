const dateTime = new Intl.DateTimeFormat("en-GB", {
  dateStyle: "medium",
  timeStyle: "short",
  timeZone: "Asia/Colombo",
});

/** Money from the API is `{amount, currency}` in minor units (API-ARCHITECTURE §3). */
export function formatMoney(money: { amount: number; currency: string }): string {
  return new Intl.NumberFormat("en-LK", { style: "currency", currency: money.currency }).format(
    money.amount / 100,
  );
}

/** ISO timestamp from the API shown in Sri Lanka time; "-" when absent. */
export function formatDateTime(iso: string | null | undefined): string {
  if (!iso) return "-";
  const date = new Date(iso);
  return Number.isNaN(date.getTime()) ? "-" : dateTime.format(date);
}

/** `datetime-local` input value (Sri Lanka time, no offset) to an ISO string the API accepts. */
export function localToIso(value: string): string | undefined {
  return value ? `${value}:00+05:30` : undefined;
}

/** ISO timestamp to a `datetime-local` input value in Sri Lanka time. */
export function isoToLocal(iso: string | null | undefined): string {
  if (!iso) return "";
  const date = new Date(new Date(iso).getTime() + 5.5 * 3600 * 1000);
  return Number.isNaN(date.getTime()) ? "" : date.toISOString().slice(0, 16);
}
