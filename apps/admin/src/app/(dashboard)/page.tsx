import type { Metadata } from "next";

export const metadata: Metadata = { title: "Dashboard" };

export default function DashboardPage() {
  return (
    <section>
      <h1 className="text-xl font-semibold">Dashboard</h1>
      <p className="mt-2 max-w-prose text-sm text-muted">
        The admin foundation is in place. Feature modules appear in the sidebar as they are built
        and when your role grants access.
      </p>
    </section>
  );
}
