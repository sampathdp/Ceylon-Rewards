"use server";

import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { apiFetch } from "@/lib/api/client";
import { cookiesFromResponse, toCookieHeader } from "@/lib/api/cookies";
import { ApiError } from "@/lib/api/errors";
import { startCsrf, xsrfHeaders } from "@/lib/api/server";
import { ADMIN_SESSION_COOKIE } from "./session";

export type LoginState = { error?: string; fieldErrors?: Record<string, string[]> };

function apiBase(): string {
  const url = process.env.API_INTERNAL_URL ?? process.env.NEXT_PUBLIC_API_URL ?? "";
  return url.replace(/\/+$/, "");
}

/**
 * Sign in against the API on the server and re-issue its admin session cookie on this origin.
 * The browser never talks to the API, and the cookie stays HttpOnly (ADR-0005).
 */
export async function loginAction(_: LoginState, form: FormData): Promise<LoginState> {
  const email = String(form.get("email") ?? "");
  const password = String(form.get("password") ?? "");

  try {
    const jar = await startCsrf();

    const response = await fetch(`${apiBase()}/admin/auth/login`, {
      method: "POST",
      cache: "no-store",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        Cookie: toCookieHeader(jar),
        ...xsrfHeaders(jar),
      },
      body: JSON.stringify({ email, password }),
    });

    if (!response.ok) {
      const problem = (await response.json().catch(() => ({}))) as {
        detail?: string;
        errors?: Record<string, string[]>;
      };
      return {
        error:
          response.status === 429
            ? "Too many attempts. Try again shortly."
            : (problem.detail ?? "Sign in failed."),
        fieldErrors: problem.errors,
      };
    }

    const session = cookiesFromResponse(response)[ADMIN_SESSION_COOKIE];
    if (!session) return { error: "Sign in failed. No session was issued." };

    (await cookies()).set(ADMIN_SESSION_COOKIE, session, {
      httpOnly: true,
      sameSite: "lax",
      secure: process.env.NODE_ENV === "production",
      path: "/",
    });
  } catch {
    return { error: "The service is unreachable. Try again." };
  }

  redirect("/");
}

export async function logoutAction(): Promise<void> {
  const store = await cookies();
  const session = store.get(ADMIN_SESSION_COOKIE);

  if (session) {
    try {
      const jar = await startCsrf({ [ADMIN_SESSION_COOKIE]: session.value });
      await apiFetch("/admin/auth/logout", {
        method: "POST",
        cache: "no-store",
        headers: { Cookie: toCookieHeader(jar), ...xsrfHeaders(jar) },
      });
    } catch (error) {
      // An expired session is already signed out; anything else is a real failure.
      if (!(error instanceof ApiError)) throw error;
    }
  }

  store.delete(ADMIN_SESSION_COOKIE);
  redirect("/login");
}
