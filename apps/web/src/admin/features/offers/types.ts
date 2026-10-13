export const OFFER_STATUSES = ["draft", "active", "paused", "expired"] as const;
export type OfferStatusValue = (typeof OFFER_STATUSES)[number];

/** Mirrors LifecycleStatus::transitions(); the API enforces them. */
export const OFFER_TRANSITIONS: Record<OfferStatusValue, OfferStatusValue[]> = {
  draft: ["active"],
  active: ["paused", "expired"],
  paused: ["active", "expired"],
  expired: [],
};

export type OfferRow = {
  id: string;
  title: string;
  summary: string | null;
  description: string | null;
  cta_label: string | null;
  cta_url: string | null;
  status: OfferStatusValue;
  is_featured: boolean;
  display_order: number;
  starts_at: string;
  ends_at: string | null;
  created_at: string;
  updated_at: string;
  partner?: { id: string; slug: string; business_name: string };
};
