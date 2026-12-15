export const CARD_STATUSES = [
  "unassigned",
  "pending",
  "active",
  "blocked",
  "lost",
  "replaced",
] as const;
export type CardStatusValue = (typeof CARD_STATUSES)[number];

export type CardRow = {
  id: string;
  card_number: string;
  kind: "physical" | "digital";
  status: CardStatusValue;
  credential_hint: string | null;
  issued_at: string;
  activated_at: string | null;
  assigned_at: string | null;
  batch?: {
    id: string;
    batch_code: string;
    organization?: { id: string; name: string } | null;
  } | null;
  membership?: { id: string; membership_number: string; member_name: string | null } | null;
  replaced_by?: string | null;
  /** Held by a live registration link (kept out of the stock given to other members). */
  reserved?: boolean;
};

export type CardBatchOrganization = {
  id: string;
  slug: string;
  name: string;
  is_platform: boolean;
};

export type CardBatch = {
  id: string;
  batch_code: string;
  /** The organization whose members get these cards. */
  organization?: CardBatchOrganization;
  quantity: number;
  generated_count: number;
  manufacturer: string | null;
  notes: string | null;
  status: "generated" | "exported" | "production" | "received" | "completed";
  exported_at: string | null;
  created_at: string | null;
};

export type CardSummary = { total: number; by_status: Record<CardStatusValue, number> };

export type CardHistory = {
  assignments: {
    membership?: { id: string; membership_number: string };
    assigned_at: string;
    unassigned_at: string | null;
    end_reason: string | null;
    reason: string | null;
  }[];
  events: {
    event: string;
    from_status: string | null;
    to_status: string | null;
    reason: string | null;
    at: string | null;
  }[];
};

/** Actions an admin can take on a card, and the permission and status each one needs. */
export type CardActionName = "assign" | "unassign" | "block" | "unblock" | "lost";
