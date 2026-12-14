"use client";

import { useCallback, useState, type ReactNode } from "react";
import { UserPlus } from "lucide-react";
import { Button } from "@/admin/components/ui/Button";
import { Modal } from "@/admin/components/ui/Modal";
import type { Page } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { CustomerForm, type CustomerOrganization } from "./CustomerForm";

/** The "Add member" dialog: organization first, then the registration details (no SMS check). */
function AddMemberModal({ onClose, organization }: { onClose: () => void; organization?: string }) {
  const session = useAdminSession();
  const canList = can(session, "organizations.view");
  // Only the organizations this admin works with; without the list the account joins the platform.
  const organizations = useAdminQuery<Page<CustomerOrganization>>(
    canList ? "/admin/organizations?per_page=100" : null,
  );
  const waiting = canList && organizations.loading && organizations.data === undefined;

  return (
    <Modal
      open
      wide
      title="Add member"
      description="Pick the organization, then the registration details. The customer ID is created automatically."
      onClose={onClose}
    >
      {waiting ? (
        <p className="py-6 text-center text-[13px] text-[var(--tx-2)]">Loading organizations…</p>
      ) : (
        <CustomerForm
          organizations={organizations.data?.data ?? []}
          defaultOrganization={organization}
          canSellMembership={can(session, "memberships.create")}
          onCancel={onClose}
          onDone={onClose}
        />
      )}
    </Modal>
  );
}

/** A button that opens the "Add member" dialog; `organization` (public id) preselects one. */
export function AddMemberButton({
  organization,
  variant = "primary",
  children,
}: {
  organization?: string;
  variant?: "primary" | "secondary" | "ghost";
  children?: ReactNode;
}) {
  const [open, setOpen] = useState(false);
  const close = useCallback(() => setOpen(false), []);

  return (
    <>
      <Button type="button" variant={variant} onClick={() => setOpen(true)}>
        {children ?? (
          <>
            <UserPlus className="size-4" aria-hidden /> Add member
          </>
        )}
      </Button>
      {open && <AddMemberModal organization={organization} onClose={close} />}
    </>
  );
}
