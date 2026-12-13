"use client";

import { useRouter } from "next/navigation";
import { useEffect } from "react";
import { setNavigator } from "@/admin/lib/api/navigate";
import { setUnauthorizedHandler } from "@/admin/lib/api/client";
import { clearSession, loadSession } from "@/admin/lib/auth/session";
import { applyStoredTheme } from "@/admin/lib/theme";

/** Wires the admin panel once: who is signed in, what a lost session does, and how actions navigate. */
export function AdminBoot() {
  const router = useRouter();

  useEffect(() => {
    applyStoredTheme();
    setNavigator((href) => router.push(href));
    setUnauthorizedHandler(clearSession);
    void loadSession();
    return () => {
      setNavigator(null);
      setUnauthorizedHandler(null);
    };
  }, [router]);

  return null;
}
