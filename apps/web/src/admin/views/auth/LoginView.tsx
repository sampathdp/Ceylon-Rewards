"use client";

import { useRouter } from "next/navigation";
import { useActionState, useEffect } from "react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import { loginAction, type LoginState } from "@/admin/lib/auth/actions";
import { useSessionState } from "@/admin/lib/auth/session";

const initial: LoginState = {};

export function LoginView() {
  const router = useRouter();
  const current = useSessionState();
  const [state, action, pending] = useActionState(loginAction, initial);

  // Already signed in: nothing to do here.
  useEffect(() => {
    if (current.status === "ready") router.replace("/admin/");
  }, [current.status, router]);

  return (
    <main className="flex min-h-dvh items-center justify-center p-6">
      <div className="w-full max-w-sm rounded-xl border border-border bg-surface p-6">
        <h1 className="text-lg font-semibold">Admin sign in</h1>
        <p className="mt-1 text-sm text-muted">Ceylon Rewards staff only.</p>
        <form action={action} className="mt-5 space-y-4" noValidate>
          {state.error && (
            <p
              role="alert"
              className="rounded-md border border-red-500/30 bg-red-500/10 px-3 py-2 text-sm text-red-300"
            >
              {state.error}
            </p>
          )}
          <Field
            label="Email"
            name="email"
            type="email"
            autoComplete="username"
            required
            error={state.fieldErrors?.email?.[0]}
          />
          <Field
            label="Password"
            name="password"
            type="password"
            autoComplete="current-password"
            required
            error={state.fieldErrors?.password?.[0]}
          />
          <Button type="submit" loading={pending} className="w-full">
            Sign in
          </Button>
        </form>
      </div>
    </main>
  );
}
