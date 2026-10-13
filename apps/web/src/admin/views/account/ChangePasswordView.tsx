"use client";

import { PageHeader } from "@/admin/components/ui/PageHeader";
import { ChangePasswordForm } from "@/admin/features/admin-users/ChangePasswordForm";

export function ChangePasswordView() {
  return (
    <section>
      <PageHeader
        title="Change password"
        description="Your other sessions are signed out when the password changes."
      />
      <ChangePasswordForm />
    </section>
  );
}
