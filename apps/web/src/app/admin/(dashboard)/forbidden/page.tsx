import type { Metadata } from "next";
import { LinkButton } from "@/admin/components/ui/Button";
import { PageHeader } from "@/admin/components/ui/PageHeader";

export const metadata: Metadata = { title: "No access" };

export default function ForbiddenPage() {
  return (
    <section>
      <PageHeader
        title="You do not have access to this page"
        description="Your role does not include the permission this page needs. Ask a Super Admin if you think that is a mistake."
      />
      <LinkButton href="/" variant="secondary">
        Back to the dashboard
      </LinkButton>
    </section>
  );
}
