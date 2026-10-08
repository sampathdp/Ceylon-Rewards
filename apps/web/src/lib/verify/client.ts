import { apiFetch } from "@/lib/api/client";
import { ApiError } from "@/lib/api/errors";

/** The one thing the verification API returns (docs/api/ENDPOINTS.md). Headlines come from the server. */
export type Verdict = {
  result: "active" | "expired" | "suspended" | "card_invalid" | "unassigned" | "invalid";
  valid: boolean;
  headline: string;
  member: null | {
    name: string | null;
    membership_number: string;
    status: "ACTIVE";
    expires_at: string;
    photo_url: string | null;
  };
};

export type VerifyOutcome =
  | { kind: "verdict"; verdict: Verdict }
  | { kind: "throttled"; retryAfter: number | null }
  | { kind: "unavailable" };

/** What an unreadable QR or tag shows: the same screen as an unknown card. */
export const INVALID_VERDICT: Verdict = {
  result: "invalid",
  valid: false,
  headline: "VERIFICATION INVALID",
  member: null,
};

/**
 * Asks the API whether this card passes. No cookies are sent (the endpoint has no
 * session), and a failure to reach the API is reported as "unavailable", never as a
 * verdict: a partner must not mistake an outage for an invalid card, or the reverse.
 */
export async function verifyCard(token: string, via: "qr" | "nfc"): Promise<VerifyOutcome> {
  try {
    const body = await apiFetch<{ data: Verdict }>("/verify", {
      method: "POST",
      body: { token, via },
      credentials: "omit",
      cache: "no-store",
    });
    return { kind: "verdict", verdict: body.data };
  } catch (error) {
    if (error instanceof ApiError && error.status === 429) {
      return { kind: "throttled", retryAfter: null };
    }
    return { kind: "unavailable" };
  }
}
