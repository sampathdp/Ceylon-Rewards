import { apiFetch } from "@/lib/api/client";
import { ApiError } from "@/lib/api/errors";
import { send } from "@/lib/auth/customer-client";

/** The signed-in user's own business profile (GET/POST/PATCH /me/business). */
export type MyBusiness = {
  id: string;
  slug: string;
  business_name: string;
  legal_name: string | null;
  description: string | null;
  website_url: string | null;
  /** draft = waiting for approval, active = live, inactive / suspended = hidden. */
  status: "draft" | "active" | "inactive" | "suspended";
  submitted_at: string | null;
  published_at: string | null;
  contact_phone: string | null;
  contact_email: string | null;
  categories?: { id: string; slug: string; name: string; is_primary: boolean }[];
};

export type BusinessInput = {
  business_name: string;
  legal_name: string | null;
  description: string | null;
  website_url: string | null;
  contact_phone: string | null;
  contact_email: string | null;
  category_ids: string[];
};

/** The caller's business, or null when they have not created one yet. */
export async function getMyBusiness(): Promise<MyBusiness | null> {
  try {
    return (
      await apiFetch<{ data: MyBusiness }>("/me/business", {
        credentials: "include",
        cache: "no-store",
      })
    ).data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) return null;
    throw error;
  }
}

export async function saveMyBusiness(input: BusinessInput, exists: boolean): Promise<MyBusiness> {
  return (await send<{ data: MyBusiness }>(exists ? "PATCH" : "POST", "/me/business", input)).data;
}
