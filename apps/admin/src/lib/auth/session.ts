import "server-only";
import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { PERMISSIONS, type Permission } from "./permissions";

export type AdminSession = {
  user: { id: string; name: string; email: string };
  permissions: readonly Permission[];
};

/** Cookie issued by the API's admin guard (ADR-0005). Never readable by JS. */
export const ADMIN_SESSION_COOKIE = "cr_admin_session";

/**
 * Local-development escape hatch so the shell can be built before the API has
 * an admin login (Phase 2). Only honoured when NODE_ENV is "development", so it
 * cannot be switched on in a production build.
 */
export function devBypassEnabled(): boolean {
  return process.env.NODE_ENV === "development" && process.env.ADMIN_DEV_AUTH_BYPASS === "1";
}

/**
 * Resolve the current admin session.
 *
 * Phase 2 replaces the body with `GET /api/v1/admin/auth/me`, forwarding the
 * incoming session cookie. Until then nothing can authenticate, so the only
 * non-null result is the development bypass.
 */
export async function getSession(): Promise<AdminSession | null> {
  if (devBypassEnabled()) {
    return {
      user: { id: "dev", name: "Dev Admin", email: "dev@localhost" },
      permissions: PERMISSIONS,
    };
  }

  // A cookie alone proves nothing; it must be validated by the API (Phase 2).
  const cookieStore = await cookies();
  void cookieStore.has(ADMIN_SESSION_COOKIE);
  return null;
}

/** Authentication boundary for every page under the (dashboard) route group. */
export async function requireSession(): Promise<AdminSession> {
  const session = await getSession();
  if (!session) redirect("/login");
  return session;
}

export function can(session: Pick<AdminSession, "permissions">, permission: Permission): boolean {
  return session.permissions.includes(permission);
}
