/**
 * Permission names, `<resource>.<action>`. These mirror the permissions seeded
 * by the API's Access module (ADR-0006). The frontend only uses them to decide
 * what to *show*; the API enforces every one of them.
 */
export const PERMISSIONS = [
  "dashboard.view",
  "customers.view",
  "customers.manage",
  "memberships.view",
  "memberships.manage",
  "cards.view",
  "cards.manage",
  "partners.view",
  "partners.manage",
  "offers.view",
  "offers.manage",
  "agreements.view",
  "agreements.manage",
  "banners.manage",
  "cms.manage",
  "media.manage",
  "reports.view",
  "verification-logs.view",
  "audit-logs.view",
  "admin-users.manage",
  "roles.manage",
  "settings.manage",
] as const;

export type Permission = (typeof PERMISSIONS)[number];
