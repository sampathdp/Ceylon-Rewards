"use client";

import { useCallback, useEffect, useId, useRef, useState } from "react";
import { createPortal } from "react-dom";
import Image from "next/image";
import { usePathname, useRouter } from "next/navigation";
import { AnimatePresence, motion, useReducedMotion } from "motion/react";
import { ArrowRight, Compass, Loader2, LogIn, X } from "lucide-react";
import { Eyebrow, Serif } from "@/components/ui/SectionHeading";
import {
  entryResolved,
  getMyOrganizations,
  hasVisitorChoice,
  markEntryResolved,
  rememberVisitorChoice,
  rememberedOrganization,
  resolveDestination,
} from "@/lib/auth/org-routing";
import { useGoToDestination } from "@/lib/auth/use-org-redirect";

/** Pages where the welcome choice would get in the way: signing in, signing up, the account. */
const SKIP = ["/login", "/register", "/forgot-password", "/reset-password", "/account"];

const clean = (path: string) => path.replace(/\/+$/, "") || "/";
const skipped = (path: string) =>
  SKIP.some((p) => clean(path) === p || clean(path).startsWith(`${p}/`));

type State =
  | { kind: "idle" }
  | { kind: "choice" }
  /** A signed-in customer is being taken to their organization. */
  | { kind: "redirecting"; name: string | null };

/**
 * First visit to the main website, once per browser session:
 * - signed in (the API answers /me/organizations): no question. On the home page the customer
 *   is taken to their organization's website (or the selection screen); elsewhere they stay.
 * - not signed in, no remembered choice: ask "Continue as Visitor" or "Login".
 *
 * A session flag (`markEntryResolved`) is set before any redirect, so returning to the main
 * site never bounces the customer again in the same session.
 */
export function WelcomeGate() {
  const pathname = usePathname();
  const router = useRouter();
  const goTo = useGoToDestination();
  const [state, setState] = useState<State>({ kind: "idle" });

  useEffect(() => {
    if (skipped(pathname) || entryResolved()) return;
    let live = true;
    getMyOrganizations()
      .then((organizations) => {
        if (!live) return;
        if (organizations === null) {
          // Not signed in.
          if (hasVisitorChoice()) markEntryResolved();
          else setState({ kind: "choice" });
          return;
        }
        markEntryResolved();
        if (clean(pathname) !== "/") return; // A deep link to a public page: leave them there.
        const destination = resolveDestination(organizations, rememberedOrganization());
        if (destination.kind === "default") return;
        setState({
          kind: "redirecting",
          name: destination.kind === "organization" ? destination.organization.name : null,
        });
        goTo(destination, null);
      })
      .catch(() => {
        // API unreachable: the public site keeps working; try again on the next page.
      });
    return () => {
      live = false;
    };
  }, [pathname, goTo]);

  const visit = useCallback(() => {
    rememberVisitorChoice();
    markEntryResolved();
    setState({ kind: "idle" });
  }, []);

  const login = useCallback(() => {
    markEntryResolved();
    setState({ kind: "idle" });
    router.push("/login");
  }, [router]);

  return (
    <>
      <WelcomeDialog open={state.kind === "choice"} onVisit={visit} onLogin={login} />
      {state.kind === "redirecting" && <Redirecting name={state.name} />}
    </>
  );
}

function Redirecting({ name }: { name: string | null }) {
  return (
    <div
      role="status"
      aria-live="polite"
      className="fixed inset-0 z-[300] flex flex-col items-center justify-center gap-5 bg-black/90 backdrop-blur-sm"
    >
      <Loader2 aria-hidden className="size-8 animate-spin text-gold" />
      <p className="text-sm tracking-wide text-foreground/85">
        {name ? `Taking you to ${name}…` : "Finding your organizations…"}
      </p>
    </div>
  );
}

const FOCUSABLE =
  'a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])';

function WelcomeDialog({
  open,
  onVisit,
  onLogin,
}: {
  open: boolean;
  onVisit: () => void;
  onLogin: () => void;
}) {
  const reduce = useReducedMotion();
  const titleId = useId();
  const textId = useId();
  const root = useRef<HTMLDivElement>(null);
  const first = useRef<HTMLButtonElement>(null);
  const [mounted, setMounted] = useState(false);

  // The portal target exists only in the browser (static export renders without a document).
  // eslint-disable-next-line react-hooks/set-state-in-effect -- one-time client mount flag
  useEffect(() => setMounted(true), []);

  // While open: lock scrolling, make the page behind inert, move focus in, restore it after.
  useEffect(() => {
    if (!open) return;
    const previous = document.activeElement as HTMLElement | null;
    const body = document.body;
    const overflow = body.style.overflow;
    body.style.overflow = "hidden";

    const node = root.current;
    const blocked = Array.from(body.children).filter(
      (el): el is HTMLElement =>
        el instanceof HTMLElement && !(node && el.contains(node)) && !el.inert,
    );
    blocked.forEach((el) => (el.inert = true));
    const focusTimer = window.setTimeout(() => first.current?.focus(), 30);
    // Escape closes the dialog as "Continue as Visitor", wherever focus happens to be.
    const onEscape = (e: KeyboardEvent) => {
      if (e.key !== "Escape") return;
      e.preventDefault();
      onVisit();
    };
    document.addEventListener("keydown", onEscape);

    return () => {
      window.clearTimeout(focusTimer);
      document.removeEventListener("keydown", onEscape);
      body.style.overflow = overflow;
      blocked.forEach((el) => (el.inert = false));
      previous?.focus?.();
    };
  }, [open, onVisit]);

  function onKeyDown(e: React.KeyboardEvent<HTMLDivElement>) {
    if (e.key !== "Tab" || !root.current) return;
    const items = Array.from(root.current.querySelectorAll<HTMLElement>(FOCUSABLE));
    if (items.length === 0) return;
    const firstItem = items[0];
    const last = items[items.length - 1];
    if (e.shiftKey && document.activeElement === firstItem) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault();
      firstItem.focus();
    }
  }

  if (!mounted) return null;

  return createPortal(
    <AnimatePresence>
      {open && (
        <motion.div
          ref={root}
          key="welcome"
          className="fixed inset-0 z-[300] flex items-end justify-center p-0 sm:items-center sm:p-6"
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          transition={{ duration: reduce ? 0 : 0.35 }}
          onKeyDown={onKeyDown}
        >
          {/* Overlay: absorbs clicks so nothing behind can be used; it is not a dismiss target. */}
          <div aria-hidden className="absolute inset-0 bg-black/75 backdrop-blur-md" />

          <motion.div
            role="dialog"
            aria-modal="true"
            aria-labelledby={titleId}
            aria-describedby={textId}
            className="relative w-full max-w-lg overflow-hidden rounded-t-[2rem] border border-gold/25 bg-[#0b0a08] p-7 shadow-[0_40px_120px_-30px_rgba(212,175,55,0.35)] sm:rounded-[2rem] sm:p-10"
            initial={reduce ? false : { y: 32, scale: 0.97 }}
            animate={{ y: 0, scale: 1 }}
            exit={reduce ? undefined : { y: 24, scale: 0.98 }}
            transition={{ duration: 0.45, ease: [0.22, 1, 0.36, 1] }}
          >
            <div
              aria-hidden
              className="pointer-events-none absolute -top-32 left-1/2 h-64 w-[130%] -translate-x-1/2 rounded-full bg-[radial-gradient(ellipse_at_center,rgba(212,175,55,0.18),transparent_65%)]"
            />

            <button
              type="button"
              onClick={onVisit}
              aria-label="Close and continue as a visitor"
              className="absolute right-4 top-4 flex size-10 items-center justify-center rounded-full text-foreground/60 transition-colors hover:bg-white/5 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold/60"
            >
              <X aria-hidden className="size-5" />
            </button>

            <div className="relative">
              <div className="mb-6 flex size-14 items-center justify-center rounded-full border border-gold/40 bg-gradient-to-br from-gold/20 via-black/40 to-transparent shadow-[0_0_24px_rgba(212,175,55,0.3)]">
                <Image
                  src="/brand/rewards-logo.png"
                  alt=""
                  width={46}
                  height={46}
                  className="size-[85%] object-contain"
                />
              </div>

              <Eyebrow>Welcome to Ceylon Rewards</Eyebrow>
              <h2 id={titleId} className="font-serif text-3xl leading-tight sm:text-4xl">
                How would you like to <Serif>continue?</Serif>
              </h2>
              <p id={textId} className="mt-3 text-sm leading-relaxed text-foreground/70">
                Browse partners and offers as a guest, or sign in to go straight to your
                organization&apos;s member site.
              </p>

              <div className="mt-8 grid gap-3">
                <ChoiceButton
                  ref={first}
                  onClick={onLogin}
                  icon={<LogIn aria-hidden className="size-5" />}
                  title="Login"
                  note="Members: your card, privileges and organization."
                  primary
                />
                <ChoiceButton
                  onClick={onVisit}
                  icon={<Compass aria-hidden className="size-5" />}
                  title="Continue as Visitor"
                  note="Explore the public website without signing in."
                />
              </div>
            </div>
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>,
    document.body,
  );
}

function ChoiceButton({
  ref,
  onClick,
  icon,
  title,
  note,
  primary = false,
}: {
  ref?: React.Ref<HTMLButtonElement>;
  onClick: () => void;
  icon: React.ReactNode;
  title: string;
  note: string;
  primary?: boolean;
}) {
  return (
    <button
      ref={ref}
      type="button"
      onClick={onClick}
      className={`group flex w-full items-center gap-4 rounded-2xl border p-4 text-left transition-all duration-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold/60 sm:p-5 ${
        primary
          ? "border-transparent bg-gold-gradient text-[#14110c] shadow-[0_10px_34px_-12px_rgba(212,175,55,0.7)] hover:shadow-[0_14px_44px_-10px_rgba(212,175,55,0.9)]"
          : "border-line-strong bg-white/[0.02] text-foreground hover:border-gold/60 hover:bg-gold/5"
      }`}
    >
      <span
        className={`flex size-11 shrink-0 items-center justify-center rounded-full ${
          primary ? "bg-black/15" : "bg-gold/10 text-gold"
        }`}
      >
        {icon}
      </span>
      <span className="min-w-0 flex-1">
        <span className="block text-[13px] font-semibold uppercase tracking-[0.16em]">{title}</span>
        <span
          className={`mt-1 block text-xs ${primary ? "text-[#14110c]/75" : "text-foreground/60"}`}
        >
          {note}
        </span>
      </span>
      <ArrowRight
        aria-hidden
        className="size-4 shrink-0 transition-transform duration-300 group-hover:translate-x-1"
      />
    </button>
  );
}
