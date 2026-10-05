import { isPermission, type Permission } from "./permissions";

export type AdminSession = {
  user: { id: string; name: string; email: string };
  permissions: readonly Permission[];
};

/** Shape of `GET /api/v1/admin/auth/me` (AdminSelfResource). */
export type AdminMeResponse = {
  data: { id: string; type: string; email: string; name: string | null; abilities: string[] };
};

/**
 * Turn the API's answer into the session the admin app uses. Abilities this build does not
 * know about are dropped (they cannot have a menu entry), and a response that is not an
 * admin is refused outright.
 */
export function toAdminSession(response: AdminMeResponse): AdminSession | null {
  const { data } = response;
  if (data.type !== "admin") return null;

  return {
    user: { id: data.id, name: data.name ?? data.email, email: data.email },
    permissions: data.abilities.filter(isPermission),
  };
}
