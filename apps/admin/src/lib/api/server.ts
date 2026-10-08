import "server-only";
import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { ADMIN_SESSION_COOKIE } from "@/lib/auth/session";
import { apiFetch } from "./client";
import { cookiesFromResponse, toCookieHeader } from "./cookies";
import { ApiError } from "./errors";

const XSRF_COOKIE = "XSRF-TOKEN";

function apiBase(): string {
  const url = process.env.API_INTERNAL_URL ?? process.env.NEXT_PUBLIC_API_URL;
  if (!url) throw new Error("API_INTERNAL_URL is not configured.");
  return url.replace(/\/+$/, "");
}

/** Start an API session and return its cookies, including the XSRF token (double-submit CSRF). */
export async function startCsrf(
  existing: Record<string, string> = {},
): Promise<Record<string, string>> {
  const response = await fetch(`${apiBase()}/admin/auth/csrf`, {
    headers: {
      Accept: "application/json",
      ...(Object.keys(existing).length ? { Cookie: toCookieHeader(existing) } : {}),
    },
    cache: "no-store",
  });
  return { ...existing, ...cookiesFromResponse(response) };
}

/** Headers carrying the XSRF token from a cookie jar. */
export function xsrfHeaders(jar: Record<string, string>): Record<string, string> {
  const token = jar[XSRF_COOKIE];
  return token ? { "X-XSRF-TOKEN": decodeURIComponent(token) } : {};
}

type Method = "GET" | "POST" | "PUT" | "PATCH" | "DELETE";

/** Send a request with the signed-in admin's session. A 401 sends the user to the login page. */
async function authenticated<T>(path: string, method: Method, body?: unknown): Promise<T> {
  const session = (await cookies()).get(ADMIN_SESSION_COOKIE);
  if (!session) redirect("/login");

  let jar: Record<string, string> = { [ADMIN_SESSION_COOKIE]: session.value };
  let headers: Record<string, string> = {};

  if (method !== "GET") {
    jar = await startCsrf(jar);
    headers = xsrfHeaders(jar);
  }
  headers.Cookie = toCookieHeader(jar);

  try {
    return await apiFetch<T>(path, { method, body, headers, cache: "no-store" });
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) redirect("/login");
    throw error;
  }
}

/**
 * Raw authenticated POST for non-JSON answers (file downloads). Returns the API response
 * untouched so the caller can stream it; the caller handles non-2xx statuses.
 */
export async function adminPostRaw(path: string, body: unknown): Promise<Response> {
  const session = (await cookies()).get(ADMIN_SESSION_COOKIE);
  if (!session) redirect("/login");

  const jar = await startCsrf({ [ADMIN_SESSION_COOKIE]: session.value });
  return fetch(`${apiBase()}${path}`, {
    method: "POST",
    cache: "no-store",
    headers: {
      Accept: "text/csv, application/json",
      "Content-Type": "application/json",
      Cookie: toCookieHeader(jar),
      ...xsrfHeaders(jar),
    },
    body: JSON.stringify(body),
  });
}

export const adminApi = {
  get: <T>(path: string) => authenticated<T>(path, "GET"),
  post: <T>(path: string, body?: unknown) => authenticated<T>(path, "POST", body),
  put: <T>(path: string, body?: unknown) => authenticated<T>(path, "PUT", body),
  patch: <T>(path: string, body?: unknown) => authenticated<T>(path, "PATCH", body),
  delete: <T>(path: string, body?: unknown) => authenticated<T>(path, "DELETE", body),
};

/** Build a query string, dropping empty values. */
export function query(
  params: Record<string, string | number | boolean | undefined | null>,
): string {
  const search = new URLSearchParams();
  for (const [key, value] of Object.entries(params)) {
    if (value === undefined || value === null || value === "") continue;
    search.set(key, String(value));
  }
  const text = search.toString();
  return text ? `?${text}` : "";
}
