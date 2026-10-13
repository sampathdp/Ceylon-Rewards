"use client";

import { apiFetch } from "@/lib/api/client";
import { ADMIN_API_BASE } from "@/admin/lib/paths";
import { ApiError, type Problem } from "./errors";

/**
 * Browser side of the admin API (ADR-0005). The session lives in an HttpOnly cookie that the
 * API sets and this code can never read; every state-changing request also carries the XSRF
 * token (double submit), exactly like the customer site. Everything is same-origin, so there is
 * no CORS and the cookie is never sent anywhere else.
 */

type Method = "GET" | "POST" | "PUT" | "PATCH" | "DELETE";

let onUnauthorized: (() => void) | null = null;

/** The admin shell registers what happens when the API says the session is gone (a redirect to sign in). */
export function setUnauthorizedHandler(handler: (() => void) | null): void {
  onUnauthorized = handler;
}

function xsrfToken(): string {
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
  return match ? decodeURIComponent(match[1]) : "";
}

/** Starts (or keeps) the admin session and receives a fresh XSRF cookie. */
async function ensureCsrf(): Promise<void> {
  await apiFetch("/admin/auth/csrf", {
    baseUrl: ADMIN_API_BASE,
    credentials: "same-origin",
    cache: "no-store",
  });
}

async function send<T>(method: Method, path: string, body?: unknown, signedIn = true): Promise<T> {
  if (method !== "GET") await ensureCsrf();

  try {
    return await apiFetch<T>(path, {
      baseUrl: ADMIN_API_BASE,
      method,
      body,
      credentials: "same-origin",
      cache: "no-store",
      headers: method === "GET" ? {} : { "X-XSRF-TOKEN": xsrfToken() },
    });
  } catch (error) {
    // A 401 on a signed-in call means the session ended; the sign-in call handles its own answer.
    if (error instanceof ApiError && error.status === 401 && signedIn) onUnauthorized?.();
    throw error;
  }
}

export const adminApi = {
  get: <T>(path: string) => send<T>("GET", path),
  post: <T>(path: string, body?: unknown) => send<T>("POST", path, body),
  put: <T>(path: string, body?: unknown) => send<T>("PUT", path, body),
  patch: <T>(path: string, body?: unknown) => send<T>("PATCH", path, body),
  delete: <T>(path: string, body?: unknown) => send<T>("DELETE", path, body),
  /** Calls made before there is a session (sign in): a 401 is an answer, not a lost session. */
  postPublic: <T>(path: string, body?: unknown) => send<T>("POST", path, body, false),
};

/**
 * POST that returns a file (the one-time manufacturer CSV). Resolves with the file and its name;
 * a non-2xx answer is thrown as an ApiError like every other call.
 */
export async function adminDownload(
  path: string,
  body: unknown,
): Promise<{ blob: Blob; filename: string }> {
  await ensureCsrf();
  const response = await fetch(`${ADMIN_API_BASE}${path}`, {
    method: "POST",
    credentials: "same-origin",
    cache: "no-store",
    headers: {
      Accept: "text/csv, application/json",
      "Content-Type": "application/json",
      "X-XSRF-TOKEN": xsrfToken(),
    },
    body: JSON.stringify(body),
  });

  if (!response.ok) {
    if (response.status === 401) onUnauthorized?.();
    const problem = (await response.json().catch(() => ({}))) as Problem;
    throw new ApiError(response.status, problem);
  }

  const disposition = response.headers.get("content-disposition") ?? "";
  const filename = /filename="?([^";]+)"?/.exec(disposition)?.[1] ?? "download.csv";
  return { blob: await response.blob(), filename };
}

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
