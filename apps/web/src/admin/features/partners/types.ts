export const PARTNER_STATUSES = ["draft", "active", "inactive", "suspended"] as const;
export type PartnerStatusValue = (typeof PARTNER_STATUSES)[number];

/** Mirrors PartnerStatus::transitions() so the UI only offers legal moves; the API enforces them. */
export const PARTNER_TRANSITIONS: Record<PartnerStatusValue, PartnerStatusValue[]> = {
  draft: ["active", "inactive"],
  active: ["inactive", "suspended"],
  inactive: ["active", "suspended"],
  suspended: ["active", "inactive"],
};

export type Category = { id: string; slug: string; name: string };

export type PartnerRow = {
  id: string;
  slug: string;
  business_name: string;
  legal_name: string | null;
  description: string | null;
  website_url: string | null;
  status: PartnerStatusValue;
  is_featured: boolean;
  source?: "admin" | "self";
  submitted_at?: string | null;
  owners?: { name: string | null; email: string }[];
  published_at: string | null;
  created_at: string;
  updated_at: string;
  categories?: (Category & { is_primary: boolean })[];
  locations_count?: number;
  offers_count?: number;
};
