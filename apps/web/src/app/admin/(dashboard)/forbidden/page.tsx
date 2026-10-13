import type { Metadata } from "next";
import Link from "@/admin/components/ui/Link";
import { PageHeader } from "@/admin/components/ui/PageHeader";

export const metadata: Metadata = { title: "No access" };

export default function ForbiddenPage() {
  return (
    <section>
      <PageHeader
        title="You do not have access to this page"
        description="Your role does not include the permission this page needs. Ask a Super Admin if you think that is a mistake."
      />
      <Link href="/" className="text-sm text-accent underline">
        Back to the dashboard
      </Link>
    </section>
  );
}
