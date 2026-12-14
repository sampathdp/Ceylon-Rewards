"use client";

import { useEffect } from "react";
import { useRouter } from "next/navigation";
import { apiFetch } from "@/lib/api/client";
import { ApiError } from "@/lib/api/errors";
import { useApi, type Loaded } from "@/lib/api/use-api";
import type { MyCard, MyMembership, MyProfile } from "@/lib/account/types";

/**
 * The signed-in area is rendered in the browser: the session cookie is HttpOnly and
 * same-origin, so `credentials: "include"` sends it and the API stays the authority on
 * every request. These hooks only decide what to show.
 */

const CHANGED = "ceylon:account-changed";

/** Tells every mounted account hook to reload (after a photo or profile change). */
export function accountChanged(): void {
  window.dispatchEvent(new Event(CHANGED));
}

async function me<T>(path: string): Promise<T | null> {
  if (!path) return null; // Disabled: report "signed out" without asking the API.
  try {
    return (await apiFetch<{ data: T }>(path, { credentials: "include", cache: "no-store" })).data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) return null;
    throw error;
  }
}

function useMe<T>(path: string): Loaded<T | null> {
  const result = useApi<T | null>(() => me<T>(path), path);
  const { reload } = result;
  useEffect(() => {
    window.addEventListener(CHANGED, reload);
    return () => window.removeEventListener(CHANGED, reload);
  }, [reload]);
  return result;
}

/**
 * Guard for every private page: the session is verified with the API, and a visitor who is
 * not signed in is sent to the login page. `customer` is undefined until it is known.
 */
export function useRequireCustomer(): { customer: MyProfile | undefined; failed: boolean } {
  const router = useRouter();
  const { data, loading, failed } = useMe<MyProfile>("/me");

  useEffect(() => {
    // An API refusal or a 401 both mean "not signed in".
    if (!loading && !data && !failed) router.replace("/login/");
  }, [loading, data, failed, router]);

  return { customer: data ?? undefined, failed };
}

/**
 * The signed-in customer for display only (navigation, menus): null when signed out,
 * undefined while loading. Unlike `useRequireCustomer` it never redirects.
 */
export function useCustomerSession(enabled = true): MyProfile | null | undefined {
  const { data, loading, failed } = useMe<MyProfile>(enabled ? "/me" : "");
  if (failed) return null;
  return loading ? undefined : (data ?? null);
}

export const useMyMembership = (): Loaded<MyMembership | null> =>
  useMe<MyMembership | null>("/me/membership");

export const useMyCard = (): Loaded<MyCard | null> => useMe<MyCard | null>("/me/card");

/** URL of the signed-in customer's own photo; the browser sends the session cookie with it. */
export function myPhotoUrl(version: number): string {
  const base = (process.env.NEXT_PUBLIC_API_URL ?? "").replace(/\/+$/, "");
  return `${base}/me/photo?v=${version}`;
}
