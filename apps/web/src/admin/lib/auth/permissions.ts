/**
 * Permission names, `<resource>.<action>`, mirroring the API's `Ability` enum
 * (apps/api/app/Modules/Access/Enums/Ability.php), which is the single source of truth.
 * A backend test fails if this list and the enum differ. The frontend only uses these to
 * decide what to *show*; the API enforces every one of them (ADR-0006).
 */
export const PERMISSIONS = [
  "dashboard.view",
  "customers.view",
  "customers.create",
  "customers.update",
  "customers.suspend",
  "partners.view",
  "partners.create",
  "partners.update",
  "partners.delete",
  "memberships.view",
  "memberships.create",
  "memberships.renew",
  "memberships.suspend",
  "cards.view",
  "cards.block",
  "cards.replace",
  "cards.assign",
  "cards.batch",
  "cards.export",
  "offers.view",
  "offers.create",
  "offers.update",
  "offers.delete",
  "agreements.view",
  "agreements.manage",
  "content.view",
  "content.update",
  "media.manage",
  "reports.view",
  "verification-logs.view",
  "audit-logs.view",
  "settings.view",
  "settings.update",
  "users.view",
  "users.manage",
  "roles.manage",
] as const;

export type Permission = (typeof PERMISSIONS)[number];

export function isPermission(value: string): value is Permission {
  return (PERMISSIONS as readonly string[]).includes(value);
}
