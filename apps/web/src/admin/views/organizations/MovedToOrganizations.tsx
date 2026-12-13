"use client";

import { useEffect } from "react";
import { useRouter } from "next/navigation";
import { adminHref } from "@/admin/lib/paths";

/** Programmes became organizations: old bookmarks land on the organization list. */
export function MovedToOrganizations() {
  const router = useRouter();
  useEffect(() => router.replace(adminHref("/organizations")), [router]);
  return (
    <p className="py-12 text-center text-[13px] text-[var(--tx-2)]">
      Programmes are now organizations. Redirecting…
    </p>
  );
}
