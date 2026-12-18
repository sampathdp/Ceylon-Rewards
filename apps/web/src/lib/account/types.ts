/**
 * Shapes of the customer-account API (`/me/*`), mirroring docs/api/ENDPOINTS.md.
 * Hand-written until packages/types is generated from the OpenAPI spec (ADR-0011).
 */
export type MembershipStatus = "pending" | "active" | "expired" | "suspended" | "cancelled";

export type MyProfile = {
  id: string;
  email: string;
  email_verified: boolean;
  phone: string | null;
  first_name: string | null;
  last_name: string | null;
  nationality?: "sri_lankan" | "foreign" | null;
  national_id?: string | null;
  passport_number?: string | null;
  /** YYYY-MM-DD */
  date_of_birth?: string | null;
  address_line?: string | null;
  /** District slug (see GET /public/districts). */
  district?: string | null;
  has_photo: boolean;
  marketing_opt_in?: boolean;
  /** When the account was created (ISO 8601). */
  created_at?: string | null;
};

export type MyMembership = {
  id: string;
  membership_number: string;
  status: MembershipStatus;
  starts_at: string;
  expires_at: string;
  days_remaining: number;
  plan?: { name: string; description: string | null };
  /** The organization the membership belongs to (the platform organization for general members). */
  organization?: {
    name: string;
    logo_url: string | null;
    primary_color: string;
    secondary_color: string;
  } | null;
  /** @deprecated alias of `organization`, kept by the API for older clients. */
  programme?: {
    name: string;
    logo_url: string | null;
    primary_color: string;
    secondary_color: string;
  } | null;
};

export type MyCard = {
  holder_name: string;
  membership_number: string;
  plan: string;
  status: MembershipStatus;
  expires_at: string;
  qr_available: boolean;
  /** The organization the membership belongs to (the platform organization for general members). */
  organization?: {
    name: string;
    logo_url: string | null;
    primary_color: string;
    secondary_color: string;
  } | null;
  /** @deprecated alias of `organization`, kept by the API for older clients. */
  programme?: {
    name: string;
    logo_url: string | null;
    primary_color: string;
    secondary_color: string;
  } | null;
};
