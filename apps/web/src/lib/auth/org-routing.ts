import { apiFetch } from "@/lib/api/client";
import { ApiError } from "@/lib/api/errors";

/**
 * Where a signed-in customer belongs after login. The organization list comes from the API
 * (`GET /me/organizations`), which derives it from the session's own records: the account
 * organization chosen at registration, memberships and open applications. Nothing here is an
 * authorization decision: organization websites are public pages, and every member endpoint
 * re-checks the session on the server.
 */

export type MyOrganizationEntry = {
  slug: string;
  name: string;
  logo_url: string | null;
  /** `/slug` when the organization is active and its website is published, else null. */
  website_path: string | null;
  is_account_organization: boolean;
  membership_status: string | null;
  has_open_application: boolean;
};

export type MyOrganizations = {
  data: MyOrganizationEntry[];
  /** Slug of the account organization (the server's active organization), if any. */
  meta: { active: string | null };
};

export type Destination =
  /** Go to an organization website (a full page load: org sites are rendered from a placeholder). */
  | { kind: "organization"; href: string; organization: MyOrganizationEntry }
  /** More than one organization website and no active one: let the customer choose. */
  | { kind: "choose"; organizations: MyOrganizationEntry[] }
  /** No organization website to go to: the default page for the caller. */
  | { kind: "default" };

/** Path of the organization selection screen. */
export const CHOOSE_ORGANIZATION_PATH = "/account/organizations";

/** The member's organizations, or null when the session is missing or expired (401). */
export async function getMyOrganizations(): Promise<MyOrganizations | null> {
  try {
    return await apiFetch<MyOrganizations>("/me/organizations", {
      credentials: "include",
      cache: "no-store",
    });
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) return null;
    throw error;
  }
}

/** Static export serves every route with a trailing slash; `/euro` becomes `/euro/`. */
export function organizationHref(websitePath: string): string {
  return websitePath.endsWith("/") ? websitePath : `${websitePath}/`;
}

/**
 * Decides the destination from the server's list only.
 *
 * 1. The active (account) organization wins: its website if published, else the default.
 * 2. Otherwise, among organizations with a published website: one goes straight there;
 *    several use the remembered choice if the server still lists it, else ask.
 * 3. None: the default.
 *
 * `remembered` is only a convenience hint from this browser; it is ignored unless it names an
 * organization the server returned for this session.
 */
export function resolveDestination(
  organizations: MyOrganizations,
  remembered?: string | null,
): Destination {
  const go = (organization: MyOrganizationEntry): Destination => ({
    kind: "organization",
    href: organizationHref(organization.website_path as string),
    organization,
  });

  const active = organizations.meta.active
    ? organizations.data.find((o) => o.slug === organizations.meta.active)
    : undefined;
  if (active) return active.website_path ? go(active) : { kind: "default" };

  const withWebsite = organizations.data.filter((o) => o.website_path);
  if (withWebsite.length === 1) return go(withWebsite[0]);
  if (withWebsite.length > 1) {
    const chosen = remembered ? withWebsite.find((o) => o.slug === remembered) : undefined;
    return chosen ? go(chosen) : { kind: "choose", organizations: withWebsite };
  }
  return { kind: "default" };
}

/* ---- Browser preferences (UX only, never authorization) ---- */

const VISITOR_KEY = "cr:visitor-choice";
const ENTRY_KEY = "cr:entry-resolved";
const REMEMBERED_KEY = "cr:last-organization";
/** How long "Continue as Visitor" is remembered. */
const VISITOR_TTL_MS = 30 * 24 * 60 * 60 * 1000;

function storage(kind: "local" | "session"): Storage | null {
  try {
    return kind === "local" ? window.localStorage : window.sessionStorage;
  } catch {
    return null; // Disabled storage (private mode, blocked cookies): behave as a first visit.
  }
}

export function hasVisitorChoice(now = Date.now()): boolean {
  const at = Number(storage("local")?.getItem(VISITOR_KEY));
  return Number.isFinite(at) && at > 0 && now - at < VISITOR_TTL_MS;
}

export function rememberVisitorChoice(): void {
  storage("local")?.setItem(VISITOR_KEY, String(Date.now()));
}

/** Clears the visitor choice, so a signed-out customer is asked again. */
export function forgetVisitorChoice(): void {
  storage("local")?.removeItem(VISITOR_KEY);
}

/** True once this browser tab session has already been routed on entry (prevents loops). */
export function entryResolved(): boolean {
  return storage("session")?.getItem(ENTRY_KEY) === "1";
}

export function markEntryResolved(): void {
  storage("session")?.setItem(ENTRY_KEY, "1");
}

export function clearEntryResolved(): void {
  storage("session")?.removeItem(ENTRY_KEY);
}

export function rememberedOrganization(): string | null {
  return storage("local")?.getItem(REMEMBERED_KEY) ?? null;
}

export function rememberOrganization(slug: string): void {
  storage("local")?.setItem(REMEMBERED_KEY, slug);
}

export function forgetOrganization(): void {
  storage("local")?.removeItem(REMEMBERED_KEY);
}

/**
 * After a successful sign-in: where to send the customer. Failures to load the list fall back
 * to the default instead of blocking the sign-in.
 */
export async function destinationAfterLogin(): Promise<Destination> {
  try {
    const organizations = await getMyOrganizations();
    return organizations
      ? resolveDestination(organizations, rememberedOrganization())
      : { kind: "default" };
  } catch {
    return { kind: "default" };
  }
}
