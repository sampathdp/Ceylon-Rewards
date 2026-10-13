"use client";

import { useRouter } from "next/navigation";
import { useEffect } from "react";
import { AdminShell } from "@/admin/components/shell/AdminShell";
import { Button } from "@/admin/components/ui/Button";
import { navigation } from "@/admin/config/navigation";
import { visibleNavigation } from "@/admin/lib/auth/navigation";
import { loadSession, useSessionState } from "@/admin/lib/auth/session";

function Splash({ children }: { children: React.ReactNode }) {
  return (
    <div className="flex min-h-dvh items-center justify-center p-6 text-sm text-muted">
      {children}
    </div>
  );
}

/**
 * Authentication boundary for every page inside the panel: nothing renders without a signed-in
 * admin (the API says so, not a flag in the browser). Authorization stays in the API; the shell
 * only shapes the navigation from the abilities it returned.
 */
export function AdminGate({ children }: { children: React.ReactNode }) {
  const router = useRouter();
  const current = useSessionState();

  useEffect(() => {
    if (current.status === "anonymous") router.replace("/admin/login/");
  }, [current.status, router]);

  if (current.status === "loading" || current.status === "anonymous") {
    return <Splash>Loading…</Splash>;
  }

  if (current.status === "error") {
    return (
      <Splash>
        <div className="space-y-3 text-center">
          <p>The service is unreachable.</p>
          <Button type="button" variant="secondary" onClick={() => void loadSession()}>
            Try again
          </Button>
        </div>
      </Splash>
    );
  }

  const { session } = current;
  const allowedHrefs = visibleNavigation(navigation, session.permissions).flatMap((section) =>
    section.items.map((item) => item.href),
  );

  return (
    <AdminShell allowedHrefs={allowedHrefs} user={session.user}>
      {children}
    </AdminShell>
  );
}
