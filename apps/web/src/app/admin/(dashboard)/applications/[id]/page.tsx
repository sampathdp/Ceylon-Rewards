import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { ApplicationView } from "@/admin/views/applications/ApplicationView";

export function generateStaticParams() {
  return [{ id: "_" }];
}
export const metadata: Metadata = { title: "Application" };
export default function Page() {
  return (
    <RequirePermission permission="applications.view">
      <ApplicationView />
    </RequirePermission>
  );
}
