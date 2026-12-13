"use client";

import { ShieldX } from "lucide-react";
import { LinkButton } from "@/admin/components/ui/Button";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import type { Permission } from "@/admin/lib/auth/permissions";
import { can, useAdminSession } from "@/admin/lib/auth/session";

/**
 * Page-level guard: the named permission, or a "no access" page. Hiding a nav item is not access
 * control; the API still enforces every ability, this just avoids rendering a page the user cannot use.
 */
export function RequirePermission({
  permission,
  children,
}: {
  permission: Permission;
  children: React.ReactNode;
}) {
  const session = useAdminSession();
  if (can(session, permission)) return <>{children}</>;

  return (
    <section>
      <PageHeader
        title="You do not have access to this page"
        icon={ShieldX}
        crumbs="Access"
        description="Your role does not include the permission this page needs. Ask a Super Admin if you think that is a mistake."
      />
      <LinkButton href="/" variant="secondary">
        Back to the dashboard
      </LinkButton>
    </section>
  );
}
