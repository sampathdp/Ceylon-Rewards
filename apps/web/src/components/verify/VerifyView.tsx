"use client";

import Link from "next/link";
import { useEffect, useRef, useState } from "react";
import {
  ArrowLeft,
  Building2,
  CheckCircle2,
  CircleSlash,
  Clock,
  PauseCircle,
  ShieldAlert,
  UserRound,
  WifiOff,
} from "lucide-react";
import { formatDate } from "@/lib/account/format";
import { readScan, looksLikeToken, type ScanInput } from "@/lib/verify/token";
import {
  INVALID_VERDICT,
  fetchMembershipProfile,
  verifyCard,
  type ProfileOutcome,
  type VerifyOutcome,
} from "@/lib/verify/client";

type State =
  | { phase: "checking" }
  | { phase: "empty" }
  | { phase: "done"; outcome: VerifyOutcome }
  | { phase: "profile-loading" }
  | { phase: "profile"; outcome: ProfileOutcome; back: VerifyOutcome };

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

  function openProfile(back: VerifyOutcome) {
    const current = scan.current;
    if (!current?.token) return;
    setState({ phase: "profile-loading" });
    fetchMembershipProfile(current.token, current.via).then((outcome) =>
      setState({ phase: "profile", outcome, back }),
    );
  }

  if (state.phase === "profile-loading") {
    return (
      <Screen tone="neutral">
        <p role="status" className="text-2xl font-semibold text-white/90">
          Loading membership profile…
        </p>
      </Screen>
    );
  }

  if (state.phase === "profile") {
    return (
      <ProfileScreen
        outcome={state.outcome}
        onBack={() => setState({ phase: "done", outcome: state.back })}
      />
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

        <div className="mt-10 flex w-full max-w-sm flex-col gap-3">
          <button
            type="button"
            onClick={() => openProfile(outcome)}
            className="flex items-center justify-center gap-2 rounded-full bg-white px-6 py-4 text-lg font-bold text-emerald-900"
          >
            <UserRound aria-hidden className="size-5" />
            View membership profile
          </button>
          <Link
            href="/account/business/"
            className="flex items-center justify-center gap-2 rounded-full border-2 border-white/80 px-6 py-4 text-lg font-bold text-white"
          >
            <Building2 aria-hidden className="size-5" />
            Create business profile
          </Link>
        </div>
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

/** The membership profile (signed-in users only) or the reason it is not shown. */
function ProfileScreen({ outcome, onBack }: { outcome: ProfileOutcome; onBack: () => void }) {
  const back = (
    <button
      type="button"
      onClick={onBack}
      className="mt-8 inline-flex items-center gap-2 text-lg font-semibold underline underline-offset-4"
    >
      <ArrowLeft aria-hidden className="size-5" />
      Back to result
    </button>
  );

  if (outcome.kind === "signin") {
    return (
      <Screen tone="neutral">
        <UserRound aria-hidden className="size-20 text-gold" strokeWidth={1.25} />
        <h1 className="mt-6 text-3xl font-semibold">Sign in to view the profile</h1>
        <p className="mt-3 max-w-xs text-lg text-white/70">
          Membership details are only shown to signed-in partners. After signing in, scan the card
          again.
        </p>
        <Link
          href="/login/"
          className="mt-8 rounded-full bg-white px-8 py-4 text-lg font-bold text-black"
        >
          Sign in
        </Link>
        {back}
      </Screen>
    );
  }

  if (outcome.kind === "throttled" || outcome.kind === "unavailable") {
    return (
      <Screen tone="warn">
        {outcome.kind === "throttled" ? (
          <Clock aria-hidden className="size-20" strokeWidth={1.5} />
        ) : (
          <WifiOff aria-hidden className="size-20" strokeWidth={1.5} />
        )}
        <h1 className="mt-6 text-3xl font-extrabold">
          {outcome.kind === "throttled" ? "TOO MANY ATTEMPTS" : "COULD NOT LOAD"}
        </h1>
        <p className="mt-4 max-w-xs text-xl">Please wait a moment and try again.</p>
        {back}
      </Screen>
    );
  }

  const { profile, verdict } = outcome;

  if (!verdict.valid || !profile) {
    return (
      <Screen tone="bad">
        <CircleSlash aria-hidden className="size-24" strokeWidth={1.5} />
        <h1 className="mt-6 text-4xl font-extrabold leading-tight">{verdict.headline}</h1>
        <p className="mt-6 max-w-xs text-xl">Do not apply the member privilege.</p>
        {back}
      </Screen>
    );
  }

  const rows: [string, string | null][] = [
    ["Membership no.", profile.membership_number],
    ["Plan", profile.plan],
    ["Organization", profile.organization],
    ["Member since", formatDate(profile.member_since)],
    ["Valid until", formatDate(profile.expires_at)],
  ];

  return (
    <Screen tone="good">
      <h1 className="text-3xl font-extrabold tracking-wide">MEMBERSHIP PROFILE</h1>
      {profile.photo_url && (
        // eslint-disable-next-line @next/next/no-img-element
        <img
          src={profile.photo_url}
          alt={`Photo of ${profile.name ?? "the member"}`}
          width={160}
          height={160}
          className="mt-6 size-40 rounded-full border-4 border-white/80 object-cover"
        />
      )}
      <p className="mt-6 text-4xl font-bold leading-tight">{profile.name}</p>
      <dl className="mt-8 w-full max-w-sm space-y-4 text-left">
        {rows
          .filter(([, value]) => value)
          .map(([label, value]) => (
            <div
              key={label}
              className="flex items-baseline justify-between gap-4 border-b border-white/25 pb-2"
            >
              <dt className="text-sm font-semibold uppercase tracking-[0.2em] opacity-80">
                {label}
              </dt>
              <dd className="text-right text-xl font-bold">{value}</dd>
            </div>
          ))}
      </dl>
      {back}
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
