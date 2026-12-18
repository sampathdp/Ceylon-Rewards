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

/** One customer on the admin detail screen: the list row plus the full profile. */
export type CustomerDetail = CustomerRow & {
  updated_at?: string | null;
  email_verified_at?: string | null;
  nationality?: "sri_lankan" | "foreign" | null;
  national_id?: string | null;
  passport_number?: string | null;
  date_of_birth?: string | null;
  address_line?: string | null;
  district?: { slug: string; name: string } | null;
  /** Short-lived signed link to the profile photo; null when there is none. */
  photo_url?: string | null;
  /** Short-lived signed link to the verification selfie / face photo shown on card scans. */
  verification_photo_url?: string | null;
  consent_version?: string | null;
  consented_at?: string | null;
  organization?: { id: string; name: string; is_platform: boolean } | null;
  memberships?: {
    id: string;
    membership_number: string;
    status: MembershipStatusValue;
    plan: { id: string; name: string } | null;
    card_number: string | null;
    starts_at: string;
    expires_at: string;
  }[];
};
