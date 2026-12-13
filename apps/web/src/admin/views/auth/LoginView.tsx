"use client";

import { useRouter } from "next/navigation";
import { useActionState, useEffect } from "react";
import { BadgeCheck, CreditCard, LockKeyhole, ScanLine, Store } from "lucide-react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import { loginAction, type LoginState } from "@/admin/lib/auth/actions";
import { useSessionState } from "@/admin/lib/auth/session";

const initial: LoginState = {};

const FEATURES = [
  { icon: BadgeCheck, label: "Approve applications and run memberships" },
  { icon: CreditCard, label: "Issue, assign and block member cards" },
  { icon: Store, label: "Manage partners and their offers" },
  { icon: ScanLine, label: "Watch card scans as they happen" },
];

export function LoginView() {
  const router = useRouter();
  const current = useSessionState();
  const [state, action, pending] = useActionState(loginAction, initial);

  // Already signed in: nothing to do here.
  useEffect(() => {
    if (current.status === "ready") router.replace("/admin/");
    if (current.status === "mfa") router.replace("/admin/mfa/");
  }, [current.status, router]);

  return (
    <main className="relative flex min-h-dvh items-center justify-center overflow-hidden p-5">
      <div
        aria-hidden
        className="pointer-events-none absolute inset-0 opacity-50 [background-image:radial-gradient(var(--line)_1px,transparent_1px)] [background-size:26px_26px] [mask-image:radial-gradient(ellipse_60%_55%_at_50%_42%,black_25%,transparent_72%)]"
      />
      <div className="adm-card adm-fade-in relative grid w-full max-w-[880px] overflow-hidden rounded-3xl border border-[var(--line)] bg-[var(--bg-1)] shadow-[var(--sh-3)] md:grid-cols-2">
        <aside className="relative hidden flex-col justify-between gap-10 overflow-hidden bg-[linear-gradient(155deg,oklch(0.26_0.045_266)_0%,oklch(0.2_0.035_266)_45%,oklch(0.13_0.016_268)_100%)] p-10 text-white md:flex">
          <div
            aria-hidden
            className="absolute inset-0 bg-[radial-gradient(460px_460px_at_100%_0%,oklch(0.8_0.12_84/0.22),transparent_60%)]"
          />
          <div className="relative">
            <div className="mb-6 grid size-14 place-items-center overflow-hidden rounded-2xl border border-[oklch(0.8_0.12_84/0.35)] bg-black p-1.5 shadow-[0_8px_20px_-6px_rgba(0,0,0,.4)]">
              {/* eslint-disable-next-line @next/next/no-img-element -- static export, small local asset */}
              <img src="/brand/logo.png" alt="" className="size-full object-contain" />
            </div>
            <p className="text-[27px] font-extrabold leading-tight">Ceylon Rewards</p>
            <p className="mt-2 max-w-xs text-[13.5px] text-white/75">
              The staff workspace for members, cards and the partner network.
            </p>
          </div>
          <ul className="relative flex flex-col gap-4">
            {FEATURES.map(({ icon: Icon, label }) => (
              <li key={label} className="flex items-center gap-3 text-[13px] text-white/90">
                <span className="grid size-[30px] shrink-0 place-items-center rounded-[9px] border border-[oklch(0.8_0.12_84/0.35)] bg-[oklch(0.8_0.12_84/0.12)] text-[oklch(0.86_0.11_88)]">
                  <Icon className="size-[15px]" aria-hidden />
                </span>
                {label}
              </li>
            ))}
          </ul>
        </aside>

        <form
          action={action}
          className="flex flex-col justify-center gap-5 px-7 py-10 sm:px-11 sm:py-12"
          noValidate
        >
          <div>
            <span className="mb-5 grid size-11 place-items-center rounded-xl border border-[var(--ac-line)] bg-[var(--ac-dim)] text-[var(--ac-bright)] md:hidden">
              <LockKeyhole className="size-5" aria-hidden />
            </span>
            <h1 className="text-[23px] font-extrabold tracking-tight">Welcome back</h1>
            <p className="mt-1 text-[13.5px] text-[var(--tx-2)]">
              Sign in to continue to your dashboard.
            </p>
          </div>
          {state.error && (
            <p
              role="alert"
              className="rounded-lg border border-[var(--bad)] bg-[var(--bad-dim)] px-3 py-2 text-[12.5px] text-[var(--bad)]"
            >
              {state.error}
            </p>
          )}
          <Field
            label="Email"
            name="email"
            type="email"
            autoComplete="username"
            placeholder="you@ceylonrewards.lk"
            required
            error={state.fieldErrors?.email?.[0]}
          />
          <Field
            label="Password"
            name="password"
            type="password"
            autoComplete="current-password"
            placeholder="••••••••"
            required
            error={state.fieldErrors?.password?.[0]}
          />
          <Button type="submit" size="lg" loading={pending} className="mt-1 w-full">
            {!pending && <LockKeyhole className="size-4" aria-hidden />}
            Sign in
          </Button>
        </form>
      </div>
    </main>
  );
}
