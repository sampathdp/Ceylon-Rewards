import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { MembershipView } from "@/admin/views/memberships/MembershipView";

export function generateStaticParams() {
  return [{ id: "_" }];
}

export const metadata: Metadata = { title: "Membership" };

export default function Page() {
  return (
    <RequirePermission permission="memberships.view">
      <MembershipView />
    </RequirePermission>
  );
}
