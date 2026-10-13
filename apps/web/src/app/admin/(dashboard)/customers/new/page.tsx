import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { NewCustomerView } from "@/admin/views/customers/NewCustomerView";

export const metadata: Metadata = { title: "Add customer" };

export default function NewCustomerPage() {
  return (
    <RequirePermission permission="customers.create">
      <NewCustomerView />
    </RequirePermission>
  );
}
