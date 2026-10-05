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
  has_photo: boolean;
};

export type MyMembership = {
  id: string;
  membership_number: string;
  status: MembershipStatus;
  starts_at: string;
  expires_at: string;
  days_remaining: number;
  plan?: { name: string; description: string | null };
};

export type MyCard = {
  holder_name: string;
  membership_number: string;
  plan: string;
  status: MembershipStatus;
  expires_at: string;
  qr_available: boolean;
};
