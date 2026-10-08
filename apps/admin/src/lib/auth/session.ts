import "server-only";
import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { apiFetch } from "@/lib/api/client";
import { ApiError } from "@/lib/api/errors";
import { PERMISSIONS, type Permission } from "./permissions";
import { toAdminSession, type AdminMeResponse, type AdminSession } from "./session-mapper";

export type { AdminSession } from "./session-mapper";

/** Cookie issued by the API's admin surface (ADR-0005). HttpOnly: this app only forwards it. */
export const ADMIN_SESSION_COOKIE = "cr_admin_session";

/**
 * Local-development escape hatch so the shell can be previewed without the API running.
 * Only honoured when NODE_ENV is "development", so it cannot be switched on in a production build.
 */
export function devBypassEnabled(): boolean {
  return process.env.NODE_ENV === "development" && process.env.ADMIN_DEV_AUTH_BYPASS === "1";
}

/**
 * Resolve the current admin from the API, forwarding the admin session cookie.
 *
 * The cookie alone proves nothing: the API validates it, checks the account is an active
 * admin, and returns its abilities. A 401 means "not signed in"; any other failure is a
 * real error and is not disguised as a login prompt.
 */
export async function getSession(): Promise<AdminSession | null> {
  if (devBypassEnabled()) {
    return {
      user: { id: "dev", name: "Dev Admin", email: "dev@localhost" },
      permissions: PERMISSIONS,
    };
  }

  const cookie = (await cookies()).get(ADMIN_SESSION_COOKIE);
  if (!cookie) return null;

  try {
    const me = await apiFetch<AdminMeResponse>("/admin/auth/me", {
      headers: { Cookie: `${ADMIN_SESSION_COOKIE}=${cookie.value}` },
      cache: "no-store",
    });
    return toAdminSession(me);
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) return null;
    throw error;
  }
}

/** Authentication boundary for every page under the (dashboard) route group. */
export async function requireSession(): Promise<AdminSession> {
  const session = await getSession();
  if (!session) redirect("/login");
  return session;
}

/**
 * Page-level guard: sign-in required, then the named permission. Hiding a nav item is not
 * access control; the API still enforces every ability, this just avoids rendering a page
 * the user cannot use.
 */
export async function requirePermission(permission: Permission): Promise<AdminSession> {
  const session = await requireSession();
  if (!can(session, permission)) redirect("/forbidden");
  return session;
}

export function can(session: Pick<AdminSession, "permissions">, permission: Permission): boolean {
  return session.permissions.includes(permission);
}
