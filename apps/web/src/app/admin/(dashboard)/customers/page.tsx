import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { CustomersView } from "@/admin/views/customers/CustomersView";

export const metadata: Metadata = { title: "Customers" };

export default function Page() {
  return (
    <RequirePermission permission="customers.view">
      <CustomersView />
    </RequirePermission>
  );
}
