import type { Metadata } from "next";
import { redirect } from "next/navigation";
import { getSession } from "@/lib/auth/session";

export const metadata: Metadata = { title: "Sign in" };

export default async function LoginPage() {
  if (await getSession()) redirect("/");

  return (
    <main className="flex min-h-dvh items-center justify-center p-6">
      <div className="w-full max-w-sm rounded-xl border border-border bg-surface p-6">
        <h1 className="text-lg font-semibold">Admin sign in</h1>
        <p className="mt-2 text-sm text-muted">
          Sign-in is not available yet. Admin authentication (with mandatory two-factor) is
          delivered in Phase 2.
        </p>
        <p className="mt-4 text-xs text-muted">
          Local development: set <code>ADMIN_DEV_AUTH_BYPASS=1</code> in <code>.env.local</code> to
          preview the shell.
        </p>
      </div>
    </main>
  );
}
