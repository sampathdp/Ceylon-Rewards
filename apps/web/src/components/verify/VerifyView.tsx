"use client";

import { useEffect, useRef, useState } from "react";
import { CheckCircle2, CircleSlash, Clock, PauseCircle, ShieldAlert, WifiOff } from "lucide-react";
import { formatDate } from "@/lib/account/format";
import { readScan, looksLikeToken, type ScanInput } from "@/lib/verify/token";
import { INVALID_VERDICT, verifyCard, type VerifyOutcome } from "@/lib/verify/client";

type State = { phase: "checking" } | { phase: "empty" } | { phase: "done"; outcome: VerifyOutcome };

/** Turns a scan into the screen to show. Only a well-formed secret ever reaches the network. */
async function decide(scan: ScanInput): Promise<State> {
  if (!scan.token) return { phase: "empty" };
  if (!looksLikeToken(scan.token)) {
    return { phase: "done", outcome: { kind: "verdict", verdict: INVALID_VERDICT } };
  }
  return { phase: "done", outcome: await verifyCard(scan.token, scan.via) };
}

/**
 * What a partner sees after scanning a card. One screen, one colour, one headline, as
 * large as the phone allows, readable at arm's length in daylight. No navigation, no
 * animation, almost no code: it must be on screen the instant the camera opens it.
 *
 * The secret is read from the address, removed from the address bar and history, and
 * sent only in the request body. The server's headline is shown as received.
 */
export function VerifyView() {
  const [state, setState] = useState<State>({ phase: "checking" });
  const scan = useRef<ScanInput | null>(null);

  useEffect(() => {
    // Read the address once: React may run this effect twice in development, and the second
    // run must not find the secret already removed from the address bar.
    scan.current ??= readScan(window.location);
    // Take the secret out of the address bar and the history entry right away.
    window.history.replaceState(null, "", "/verify");

    let live = true;
    decide(scan.current).then((next) => live && setState(next));
    return () => {
      live = false;
    };
  }, []);

  if (state.phase === "checking") {
    return (
      <Screen tone="neutral">
        <p role="status" className="text-2xl font-semibold text-white/90">
          Checking card…
        </p>
      </Screen>
    );
  }

  if (state.phase === "empty") {
    return (
      <Screen tone="neutral">
        <ShieldAlert aria-hidden className="size-20 text-gold" strokeWidth={1.25} />
        <h1 className="mt-6 text-3xl font-semibold">Scan a Ceylon Rewards card</h1>
        <p className="mt-3 max-w-xs text-lg text-white/70">
          Point the camera at a member&apos;s QR code, or tap an NFC card, to check it here.
        </p>
      </Screen>
    );
  }

  const { outcome } = state;

  if (outcome.kind === "unavailable") {
    return (
      <Screen tone="warn">
        <WifiOff aria-hidden className="size-20" strokeWidth={1.5} />
        <h1 className="mt-6 text-4xl font-extrabold leading-tight">COULD NOT CHECK</h1>
        <p className="mt-4 max-w-xs text-xl">
          This is a connection problem, not a verdict on the card. Check your signal and scan again.
        </p>
      </Screen>
    );
  }

  if (outcome.kind === "throttled") {
    return (
      <Screen tone="warn">
        <Clock aria-hidden className="size-20" strokeWidth={1.5} />
        <h1 className="mt-6 text-4xl font-extrabold leading-tight">TOO MANY ATTEMPTS</h1>
        <p className="mt-4 max-w-xs text-xl">Please wait a few minutes and try again.</p>
      </Screen>
    );
  }

  const v = outcome.verdict;

  if (v.valid && v.member) {
    return (
      <Screen tone="good">
        <CheckCircle2 aria-hidden className="size-16" strokeWidth={1.75} />
        <h1 className="mt-3 text-6xl font-extrabold tracking-wide">{v.headline}</h1>

        {v.member.photo_url && (
          // Plain <img>: a short-lived signed address from the API, loaded once, never cached.
          // eslint-disable-next-line @next/next/no-img-element
          <img
            src={v.member.photo_url}
            alt={`Photo of ${v.member.name ?? "the member"}`}
            width={192}
            height={192}
            className="mt-8 size-48 rounded-full border-4 border-white/80 object-cover"
          />
        )}

        <dl className="mt-8 w-full max-w-sm space-y-4">
          <div>
            <dt className="text-sm font-semibold uppercase tracking-[0.2em] opacity-80">Member</dt>
            <dd className="mt-1 text-4xl font-bold leading-tight">{v.member.name}</dd>
          </div>
          <div>
            <dt className="text-sm font-semibold uppercase tracking-[0.2em] opacity-80">
              Membership no.
            </dt>
            <dd className="mt-1 font-mono text-2xl font-bold tracking-widest">
              {v.member.membership_number}
            </dd>
          </div>
          <div>
            <dt className="text-sm font-semibold uppercase tracking-[0.2em] opacity-80">
              Valid until
            </dt>
            <dd className="mt-1 text-2xl font-bold">{formatDate(v.member.expires_at)}</dd>
          </div>
        </dl>
      </Screen>
    );
  }

  if (v.result === "unassigned") {
    return (
      <Screen tone="neutral">
        <ShieldAlert aria-hidden className="size-20 text-gold" strokeWidth={1.25} />
        <h1 className="mt-6 text-3xl font-semibold">Ceylon Rewards Card</h1>
        <p className="mt-3 max-w-xs text-lg text-white/70">This card has not been activated yet.</p>
        <p className="mt-2 max-w-xs text-sm text-white/50">
          Please contact Ceylon Rewards to activate this card.
        </p>
      </Screen>
    );
  }

  // Every other verdict: the server's headline, an icon, and nothing about the card holder.
  const look =
    v.result === "expired"
      ? { tone: "warn" as const, Icon: Clock }
      : v.result === "suspended"
        ? { tone: "warn" as const, Icon: PauseCircle }
        : { tone: "bad" as const, Icon: CircleSlash };

  return (
    <Screen tone={look.tone}>
      <look.Icon aria-hidden className="size-24" strokeWidth={1.5} />
      <h1 className="mt-6 text-5xl font-extrabold leading-tight">{v.headline}</h1>
      <p className="mt-6 max-w-xs text-xl">Do not apply the member privilege.</p>
    </Screen>
  );
}

const TONES = {
  good: "bg-emerald-700 text-white",
  warn: "bg-amber-500 text-black",
  bad: "bg-red-700 text-white",
  neutral: "bg-[#0b0b0b] text-white",
} as const;

function Screen({ tone, children }: { tone: keyof typeof TONES; children: React.ReactNode }) {
  return (
    <main
      aria-live="assertive"
      className={`flex min-h-dvh flex-col items-center justify-center px-6 py-10 text-center ${TONES[tone]}`}
    >
      {children}
      <p className="mt-12 text-xs font-semibold uppercase tracking-[0.3em] opacity-60">
        Ceylon Rewards · Card verification
      </p>
    </main>
  );
}
