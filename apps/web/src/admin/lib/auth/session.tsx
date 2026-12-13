"use client";

import { useSyncExternalStore } from "react";
import { adminApi } from "@/admin/lib/api/client";
import { ApiError } from "@/admin/lib/api/errors";
import type { Permission } from "./permissions";
import { toAdminSession, type AdminMeResponse, type AdminSession } from "./session-mapper";

export type { AdminSession } from "./session-mapper";

/**
 * Who is signed in, as the API says. The session cookie is HttpOnly (this code never sees it);
 * the only way to know whether it is valid is to ask `GET /admin/auth/me`. The answer also lists
 * the admin's abilities, which only decide what to *show*: the API enforces every one (ADR-0006).
 */
export type SessionState =
  | { status: "loading" }
  | { status: "anonymous" }
  | { status: "mfa" }
  | { status: "error" }
  | { status: "ready"; session: AdminSession };

const LOADING: SessionState = { status: "loading" };
let state: SessionState = LOADING;
const listeners = new Set<() => void>();

function set(next: SessionState): void {
  state = next;
  listeners.forEach((listener) => listener());
}

/** Ask the API who this browser is. MFA is a signed-in step, not a service failure. */
export async function loadSession(): Promise<void> {
  try {
    const me = await adminApi.get<AdminMeResponse>("/admin/auth/me");
    const session = toAdminSession(me);
    set(session ? { status: "ready", session } : { status: "anonymous" });
  } catch (error) {
    set(
      error instanceof ApiError && error.status === 401
        ? { status: "anonymous" }
        : error instanceof ApiError &&
            error.status === 403 &&
            (error.code === "mfa_required" || error.code === "mfa_enrollment_required")
          ? { status: "mfa" }
          : { status: "error" },
    );
  }
}

/** The session is gone (signed out, or the API said 401): back to anonymous. */
export function clearSession(): void {
  set({ status: "anonymous" });
}

export function useSessionState(): SessionState {
  return useSyncExternalStore(
    (listener) => {
      listeners.add(listener);
      return () => listeners.delete(listener);
    },
    () => state,
    () => LOADING,
  );
}

/** The signed-in admin. Only call inside the admin gate, which renders children once signed in. */
export function useAdminSession(): AdminSession {
  const current = useSessionState();
  if (current.status !== "ready") throw new Error("useAdminSession used outside the admin gate.");
  return current.session;
}

export function can(session: Pick<AdminSession, "permissions">, permission: Permission): boolean {
  return session.permissions.includes(permission);
}
