import type { Metadata } from "next";
import { RequirePermission } from "@/admin/components/shell/RequirePermission";
import { PageEditorView } from "@/admin/views/organizations/PageEditorView";

export function generateStaticParams() {
  return [{ id: "_", page: "_" }];
}
export const metadata: Metadata = { title: "Edit page" };
export default function Page() {
  return (
    <RequirePermission permission="organization-pages.view">
      <PageEditorView />
    </RequirePermission>
  );
}
