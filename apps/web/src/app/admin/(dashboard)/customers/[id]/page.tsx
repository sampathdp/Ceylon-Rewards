import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { CustomerView } from "@/admin/views/customers/CustomerView";

export function generateStaticParams() {
  return [{ id: "_" }];
}

export const metadata: Metadata = { title: "Customer" };

export default function Page() {
  return (
    <RequirePermission permission="customers.view">
      <CustomerView />
    </RequirePermission>
  );
}
