"use client";

import { BackLink } from "@/admin/components/ui/Detail";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { CustomerForm } from "@/admin/features/customers/CustomerForm";

export function NewCustomerView() {
  return (
    <section>
      <BackLink href="/customers">All customers</BackLink>
      <PageHeader
        title="Add customer"
        description="The same details as registration, without the SMS check. The customer ID is created automatically."
      />
      <CustomerForm />
    </section>
  );
}
