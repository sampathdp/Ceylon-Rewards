import { apiFetch } from "@/lib/api/client";
import { ApiError } from "@/lib/api/errors";
import { send } from "@/lib/auth/customer-client";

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

/** The fuller membership profile a signed-in user gets for an ACTIVE card (POST /verify/profile). */
export type MembershipProfile = {
  name: string | null;
  membership_number: string;
  status: "ACTIVE";
  plan: string | null;
  organization: string | null;
  member_since: string;
  expires_at: string;
  photo_url: string | null;
};

export type ProfileOutcome =
  | { kind: "profile"; verdict: Omit<Verdict, "member">; profile: MembershipProfile | null }
  | { kind: "signin" }
  | { kind: "throttled" }
  | { kind: "unavailable" };

/**
 * Asks for the membership profile behind a scan. Needs the signed-in session (cookie + XSRF), so a
 * 401 is reported as "signin", not as a verdict. Same rule as `verifyCard`: an outage is never a verdict.
 */
export async function fetchMembershipProfile(
  token: string,
  via: "qr" | "nfc",
): Promise<ProfileOutcome> {
  try {
    const body = await send<{
      data: Omit<Verdict, "member"> & { profile: MembershipProfile | null };
    }>("POST", "/verify/profile", { token, via });
    const { profile, ...verdict } = body.data;
    return { kind: "profile", verdict, profile };
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) return { kind: "signin" };
    if (error instanceof ApiError && error.status === 429) return { kind: "throttled" };
    return { kind: "unavailable" };
  }
}
