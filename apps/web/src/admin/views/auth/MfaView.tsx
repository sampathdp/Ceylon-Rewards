"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import Image from "next/image";
import QRCode from "qrcode";
import { KeyRound, ShieldCheck } from "lucide-react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import { Alert } from "@/admin/components/ui/Form";
import { adminApi } from "@/admin/lib/api/client";
import { ApiError } from "@/admin/lib/api/errors";
import { loadSession } from "@/admin/lib/auth/session";

type State = "loading" | "enroll" | "challenge" | "ready";

export function MfaView() {
  const router = useRouter();
  const [state, setState] = useState<State>("loading");
  const [code, setCode] = useState("");
  const [secret, setSecret] = useState("");
  const [qr, setQr] = useState("");
  const [recovery, setRecovery] = useState<string[]>([]);
  const [useRecovery, setUseRecovery] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");

  useEffect(() => {
    adminApi.get<{ data: { state: State } }>("/admin/auth/mfa").then(
      ({ data }) => {
        setState(data.state);
        if (data.state === "ready") router.replace("/admin/");
      },
      (cause: unknown) => {
        if (cause instanceof ApiError && cause.status === 401) router.replace("/admin/login/");
        else setError("Unable to check sign in. Try again.");
      },
    );
  }, [router]);

  async function begin() {
    setBusy(true);
    setError("");
    try {
      const { data } = await adminApi.post<{ data: { secret: string; provisioning_uri: string } }>(
        "/admin/auth/mfa/enroll",
      );
      setQr(await QRCode.toDataURL(data.provisioning_uri));
      setSecret(data.secret);
    } catch (cause) {
      setError(cause instanceof ApiError ? cause.message : "Unable to begin setup.");
    } finally {
      setBusy(false);
    }
  }

  async function submit(event: React.FormEvent) {
    event.preventDefault();
    setBusy(true);
    setError("");
    try {
      if (state === "enroll") {
        const { data } = await adminApi.post<{ data: { recovery_codes: string[] } }>(
          "/admin/auth/mfa/confirm",
          { code },
        );
        setRecovery(data.recovery_codes);
        setState("ready");
      } else {
        await adminApi.post(useRecovery ? "/admin/auth/mfa/recover" : "/admin/auth/mfa/verify", {
          code,
        });
        await loadSession();
        router.replace("/admin/");
      }
      setCode("");
    } catch (cause) {
      setError(cause instanceof ApiError ? cause.message : "Verification failed. Try again.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <main className="grid min-h-dvh place-items-center bg-[var(--bg-0)] bg-[radial-gradient(circle_at_50%_0%,var(--ac-dim),transparent_45%)] p-5">
      <div className="adm-card w-full max-w-md rounded-2xl border border-[var(--line)] bg-[var(--bg-1)] p-6 shadow-[var(--sh-1)] sm:p-8">
        <div className="mb-6 flex items-center gap-3">
          <span className="grid size-11 shrink-0 place-items-center rounded-xl border border-[var(--ac-line)] bg-[var(--ac-dim)] text-[var(--ac-bright)]">
            <ShieldCheck className="size-5" aria-hidden />
          </span>
          <div>
            <p className="eyebrow">Ceylon Rewards · Admin</p>
            <h1 className="text-xl font-semibold tracking-tight">Administrator verification</h1>
          </div>
        </div>
        <div className="space-y-5">
          {state === "loading" && (
            <div
              className="flex items-center gap-3 text-[13px] text-[var(--tx-2)]"
              aria-live="polite"
            >
              <span
                className="size-5 animate-spin rounded-full border-2 border-[var(--line)] border-t-[var(--ac)]"
                aria-hidden
              />
              Checking sign in…
            </div>
          )}
          {state === "enroll" && !secret && (
            <>
              <p className="text-[13px] leading-6 text-[var(--tx-1)]">
                Set up an authenticator app to access the admin panel. You will scan a QR code and
                confirm a six digit code.
              </p>
              <Button type="button" className="w-full" onClick={() => void begin()} loading={busy}>
                <KeyRound className="size-4" aria-hidden /> Begin setup
              </Button>
            </>
          )}
          {state === "enroll" && secret && (
            <>
              <p className="text-[13px] leading-6 text-[var(--tx-1)]">
                Scan this QR code in your authenticator app, then enter its six digit code.
              </p>
              <div className="flex flex-col items-center gap-3 rounded-xl border border-[var(--line)] bg-[var(--bg-3)] p-4">
                {/* A data URL stays on this device and is never sent to an external QR service. */}
                <Image
                  src={qr}
                  alt="Authenticator setup QR code"
                  width={192}
                  height={192}
                  unoptimized
                  className="size-48 rounded-lg bg-white p-2"
                />
                <p className="w-full text-center text-xs text-[var(--tx-2)]">
                  Manual key
                  <code className="num mt-1 block break-all rounded-md bg-[var(--bg-1)] px-2 py-1.5 text-[12.5px] text-[var(--tx-0)]">
                    {secret}
                  </code>
                </p>
              </div>
            </>
          )}
          {state === "challenge" && (
            <p className="text-[13px] leading-6 text-[var(--tx-1)]">
              Enter your authenticator code to finish signing in.
            </p>
          )}
          {(state === "challenge" || (state === "enroll" && secret)) && (
            <form onSubmit={(event) => void submit(event)} className="space-y-4">
              <Field
                label={useRecovery ? "Recovery code" : "Six digit code"}
                name="code"
                value={code}
                onChange={(event) => setCode(event.target.value)}
                autoComplete="one-time-code"
                inputMode={useRecovery ? "text" : "numeric"}
                className="num text-center text-lg tracking-[0.3em]"
                required
              />
              <Button type="submit" className="w-full" loading={busy}>
                Verify
              </Button>
              {state === "challenge" && (
                <button
                  type="button"
                  className="block w-full text-center text-[13px] font-semibold text-[var(--ac-bright)] hover:underline"
                  onClick={() => {
                    setUseRecovery(!useRecovery);
                    setCode("");
                  }}
                >
                  {useRecovery ? "Use authenticator" : "Use a recovery code"}
                </button>
              )}
            </form>
          )}
          {recovery.length > 0 && (
            <div role="status" className="space-y-3">
              <Alert tone="warn">
                Save these one-time recovery codes now. They will not be shown again.
              </Alert>
              <ul className="grid grid-cols-2 gap-2">
                {recovery.map((item) => (
                  <li
                    key={item}
                    className="num rounded-md border border-[var(--line)] bg-[var(--bg-3)] px-2 py-1.5 text-center text-[13px]"
                  >
                    {item}
                  </li>
                ))}
              </ul>
              <Button
                type="button"
                className="w-full"
                onClick={async () => {
                  await loadSession();
                  router.replace("/admin/");
                }}
              >
                I saved my codes
              </Button>
            </div>
          )}
          {error && <Alert>{error}</Alert>}
        </div>
      </div>
    </main>
  );
}
