"use client";

import { runAction, type ActionState } from "@/admin/lib/api/action-state";
import { adminApi } from "@/admin/lib/api/client";
import { adminNavigate } from "@/admin/lib/api/navigate";
import { clearSession } from "./session";

export type LoginState = ActionState;

/**
 * Sign in against the API. It answers with the HttpOnly admin session cookie, which the browser
 * keeps and this code never reads (ADR-0005); we then ask who we are and open the dashboard.
 */
export async function loginAction(_: LoginState, form: FormData): Promise<LoginState> {
  const result = await runAction(() =>
    adminApi.postPublic<{ data: { mfa_state: "enroll" | "challenge" } }>("/admin/auth/login", {
      email: String(form.get("email") ?? ""),
      password: String(form.get("password") ?? ""),
    }),
  );
  if (!result.ok) {
    return { error: result.error ?? "Sign in failed.", fieldErrors: result.fieldErrors };
  }

  adminNavigate("/mfa");
  return { ok: true };
}

export async function logoutAction(): Promise<void> {
  try {
    await adminApi.post("/admin/auth/logout");
  } catch {
    // An expired session is already signed out; the cookie is gone either way.
  }
  clearSession();
  adminNavigate("/login");
}
