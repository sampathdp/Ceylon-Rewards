export const MEMBERSHIP_STATUSES = [
  "pending",
  "active",
  "expired",
  "suspended",
  "cancelled",
] as const;
export type MembershipStatusValue = (typeof MEMBERSHIP_STATUSES)[number];

export type MembershipRow = {
  id: string;
  membership_number: string;
  status: MembershipStatusValue;
  starts_at: string;
  expires_at: string;
  created_at: string;
  /** The physical card from stock this membership holds, when one was loaded and assigned. */
  card_number?: string | null;
  plan?: { id: string; code: string; name: string };
  customer?: { id: string; name: string | null; email: string };
  history?: { from: string | null; to: string; reason: string | null; at: string }[];
  renewals?: {
    id: string;
    kind: string;
    price: { amount: number; currency: string };
    new_expires_at: string;
    purchased_at: string;
  }[];
};

export type Plan = {
  id: string;
  code: string;
  name: string;
  duration_months: number;
  price: { amount: number; currency: string };
};

export type CustomerRow = {
  id: string;
  email: string;
  phone: string | null;
  first_name: string | null;
  last_name: string | null;
  status: "active" | "suspended" | "anonymized";
  email_verified: boolean;
  marketing_opt_in: boolean;
  last_login_at: string | null;
  created_at: string | null;
};
