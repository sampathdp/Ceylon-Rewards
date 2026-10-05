/**
 * Where a card's secret comes from. The canonical address keeps it in the URL FRAGMENT
 * (`/verify#<token>`), which browsers never send to any server (ADR-0008). A path form
 * (`/verify/<token>`) is also accepted for tags written by third-party tools, but the
 * path does reach server logs, so it is only a compatibility fallback.
 *
 * The secret is never sent anywhere except in the body of the POST to the API.
 */

export type ScanInput = { token: string | null; via: "qr" | "nfc" };

/** A card secret is 32 lowercase hex characters. Anything else is not worth sending. */
const TOKEN = /^[0-9a-f]{32}$/;

/** Decoding can throw on a stray `%`; an undecodable value is simply not a token. */
function decode(value: string): string {
  try {
    return decodeURIComponent(value).trim();
  } catch {
    return "";
  }
}

export function readScan(location: { hash: string; pathname: string; search: string }): ScanInput {
  const via = new URLSearchParams(location.search).get("via") === "nfc" ? "nfc" : "qr";

  const fromHash = decode(location.hash.replace(/^#/, ""));
  const fromPath = decode(location.pathname.split("/").filter(Boolean)[1] ?? "");
  const candidate = fromHash || fromPath;

  return { token: candidate || null, via };
}

/** Whether to bother the API at all. A malformed value is shown as invalid without a network call. */
export const looksLikeToken = (token: string): boolean => TOKEN.test(token);
