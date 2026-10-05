import "server-only";
import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { apiFetch } from "@/lib/api/client";
import { ApiError } from "@/lib/api/errors";
import type { MyCard, MyMembership, MyProfile } from "@/lib/account/types";

/**
 * Server side of customer sessions. Every call forwards the browser's session cookie
 * to the API's `/me/*` endpoints, which are scoped to the signed-in customer, so
 * there is no id to pass and nothing to swap. Answers are never cached.
 */

async function cookieHeader(): Promise<string> {
  const jar = await cookies();
  return jar
    .getAll()
    .map((c) => `${c.name}=${c.value}`)
    .join("; ");
}

/** Reads a `/me/*` resource. Returns null when not signed in; other failures throw. */
async function meGet<T>(path: string): Promise<T | null> {
  const cookie = await cookieHeader();
  if (!cookie) return null;

  try {
    return (await apiFetch<{ data: T }>(path, { headers: { Cookie: cookie }, cache: "no-store" }))
      .data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) return null;
    throw error;
  }
}

/** The signed-in customer, or null. Any API refusal means "not signed in". */
export async function getCustomer(): Promise<MyProfile | null> {
  try {
    return await meGet<MyProfile>("/me");
  } catch (error) {
    if (error instanceof ApiError) return null;
    throw error;
  }
}

/**
 * Guard for every private page: the session is verified with the API before anything
 * renders. (Layouts do not re-run on client navigation, so each page calls this itself.)
 */
export async function requireCustomer(): Promise<MyProfile> {
  const customer = await getCustomer();
  if (!customer) redirect("/login");
  return customer;
}

export const getMyMembership = () => meGet<MyMembership | null>("/me/membership");

export const getMyCard = () => meGet<MyCard | null>("/me/card");

/** The raw bytes of the customer's own photo, for the proxy route. Null when none or not signed in. */
export async function fetchMyPhoto(): Promise<Response | null> {
  const cookie = await cookieHeader();
  if (!cookie) return null;

  const base = process.env.API_INTERNAL_URL ?? process.env.NEXT_PUBLIC_API_URL;
  if (!base) return null;

  const response = await fetch(`${base.replace(/\/+$/, "")}/me/photo`, {
    headers: { Cookie: cookie, Accept: "image/jpeg" },
    cache: "no-store",
  });
  return response.ok ? response : null;
}
