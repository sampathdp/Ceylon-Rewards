import { AdminShell } from "@/components/shell/AdminShell";
import { navigation } from "@/config/navigation";
import { visibleNavigation } from "@/lib/auth/navigation";
import { requireSession } from "@/lib/auth/session";

/**
 * Authentication boundary: nothing under this route group renders without a
 * session. Authorization stays in the API; here we only shape the navigation.
 */
export default async function DashboardLayout({ children }: { children: React.ReactNode }) {
  const session = await requireSession();
  const allowedHrefs = visibleNavigation(navigation, session.permissions).flatMap((section) =>
    section.items.map((item) => item.href),
  );

  return (
    <AdminShell allowedHrefs={allowedHrefs} user={session.user}>
      {children}
    </AdminShell>
  );
}
