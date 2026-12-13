"use client";

import { useState } from "react";
import Link from "next/link";
import {
  Camera,
  Globe,
  Play,
  Link2,
  Sparkles,
  Mail,
  Phone,
  MapPin,
  CheckCircle2,
  ArrowRight,
  ShieldCheck,
  Crown,
} from "lucide-react";
import { Container } from "@/components/ui/Container";
import { Logo } from "./Logo";
import { site } from "@/lib/data/site";
import { subscribeNewsletter } from "@/lib/api/newsletter";

const exploreLinks = [
  { href: "/partners", label: "Partners Directory" },
  { href: "/offers", label: "Exclusive Offers" },
  { href: "/membership", label: "Membership Tiers" },
  { href: "/how-it-works", label: "How It Works" },
  { href: "/about", label: "About Ceylon Rewards" },
];

const supportLinks = [
  { href: "/membership#faq", label: "Member FAQ" },
  { href: "/contact", label: "Concierge & Support" },
  { href: "/become-a-partner", label: "Partner Acquisition" },
  { href: "/terms", label: "Terms of Membership" },
  { href: "/privacy", label: "Privacy Policy" },
];

const socialIcons = { Instagram: Camera, Facebook: Globe, YouTube: Play, LinkedIn: Link2 };
const socialLinks = site.social.map((link) => ({
  ...link,
  icon: socialIcons[link.name as keyof typeof socialIcons],
}));

export function Footer() {
  const [email, setEmail] = useState("");
  const [subscribed, setSubscribed] = useState(false);
  const [loading, setLoading] = useState(false);
  const [subscribeError, setSubscribeError] = useState("");

  const handleSubscribe = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!email || !email.includes("@")) return;
    setLoading(true);
    setSubscribeError("");
    try {
      await subscribeNewsletter(email);
      setSubscribed(true);
    } catch {
      setSubscribeError("We could not save your subscription. Please try again.");
    } finally {
      setLoading(false);
    }
  };

  return (
    <footer className="relative mt-32 border-t border-gold/20 bg-gradient-to-b from-[#080706] via-[#050504] to-[#020202] text-foreground font-sans overflow-hidden">
      {/* Top Metallic Gold Accent Bar */}
      <div
        aria-hidden="true"
        className="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-gold/60 to-transparent shadow-[0_0_15px_rgba(212,175,55,0.4)]"
      />

      {/* Ambient background glow */}
      <div
        aria-hidden="true"
        className="pointer-events-none absolute left-1/2 top-0 -z-10 h-96 w-full max-w-7xl -translate-x-1/2 bg-[radial-gradient(ellipse_at_top,rgba(212,175,55,0.06),transparent_70%)] blur-3xl"
      />

      <Container className="pt-16 pb-12 lg:pt-20 lg:pb-14">
        {/* VIP Newsletter Banner */}
        <div className="relative mb-20 overflow-hidden rounded-3xl border border-gold/25 bg-gradient-to-r from-[#12100a] via-[#0a0907] to-[#0d0c09] p-8 lg:p-12 shadow-2xl">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -right-20 -top-20 size-72 rounded-full bg-gold/10 blur-3xl"
          />

          <div className="relative z-10 grid gap-8 lg:grid-cols-[1.2fr_1fr] lg:items-center">
            <div>
              <div className="inline-flex items-center gap-2 rounded-full border border-gold/30 bg-gold/10 px-3.5 py-1 text-xs font-semibold uppercase tracking-[0.25em] text-gold-light">
                <Crown className="size-3.5 text-gold" />
                Inner Circle Access
              </div>
              <h2 className="mt-4 font-serif text-2xl font-normal text-white sm:text-3xl lg:text-4xl">
                Elevate Your Lifestyle Experience
              </h2>
              <p className="mt-2.5 max-w-xl text-sm leading-relaxed text-muted">
                Subscribe to receive private invitations, seasonal partner reveals, and bespoke
                member privileges directly to your inbox.
              </p>
            </div>

            <div>
              {subscribed ? (
                <div className="flex items-center gap-3 rounded-2xl border border-gold/40 bg-gold/10 p-5 text-gold-light">
                  <CheckCircle2 className="size-6 text-gold shrink-0" />
                  <div>
                    <p className="font-semibold text-white text-sm">Welcome to the Inner Circle</p>
                    <p className="text-xs text-muted">
                      You will receive exclusive member updates shortly.
                    </p>
                  </div>
                </div>
              ) : (
                <form onSubmit={handleSubscribe} className="flex flex-col sm:flex-row gap-3">
                  <div className="relative flex-1">
                    <Mail className="absolute left-4 top-1/2 size-4 -translate-y-1/2 text-gold/60" />
                    <input
                      type="email"
                      value={email}
                      onChange={(e) => setEmail(e.target.value)}
                      placeholder="Enter your email address..."
                      required
                      className="w-full rounded-2xl border border-line-strong bg-black/60 py-3.5 pl-11 pr-4 text-sm text-foreground placeholder-muted/60 transition-all focus:border-gold focus:bg-black/90 focus:outline-none focus:ring-1 focus:ring-gold/50"
                    />
                  </div>
                  <button
                    type="submit"
                    disabled={loading}
                    className="inline-flex items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-gold via-[#e8d5a8] to-gold-dark px-6 py-3.5 text-xs font-bold uppercase tracking-widest text-black transition-all hover:brightness-110 active:scale-[0.98] disabled:opacity-50 shadow-[0_0_20px_rgba(212,175,55,0.25)]"
                  >
                    {loading ? "Joining..." : "Subscribe"}
                    <ArrowRight className="size-4" />
                  </button>
                  {subscribeError && (
                    <p role="alert" className="text-sm text-red-300">
                      {subscribeError}
                    </p>
                  )}
                </form>
              )}
            </div>
          </div>
        </div>

        {/* Main Footer Navigation Grid */}
        <div className="grid gap-12 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1.3fr] lg:gap-14">
          {/* Brand Column */}
          <div className="space-y-6">
            <div>
              <Logo />
            </div>

            <p className="font-serif text-xl italic leading-snug text-gold-light/95">
              &ldquo;{site.tagline}&rdquo;
            </p>

            <p className="max-w-sm text-xs leading-relaxed text-muted">
              The premier private lifestyle membership club connecting discerning individuals with
              Sri Lanka&apos;s finest dining, hospitality, wellness, and luxury institutions.
            </p>

            <div className="space-y-2 pt-2 text-xs text-muted">
              <div className="flex items-center gap-2 text-foreground/80">
                <ShieldCheck className="size-4 text-gold shrink-0" />
                <span>100% Certified Ceylon Rewards Partners</span>
              </div>
              <div className="flex items-center gap-2 text-foreground/80">
                <Crown className="size-4 text-gold shrink-0" />
                <span>Instant Digital QR Verification</span>
              </div>
            </div>
          </div>

          {/* Column 2: Explore */}
          <div>
            <h3 className="text-xs font-bold uppercase tracking-[0.25em] text-gold">Explore</h3>
            <ul className="mt-6 space-y-3.5 text-sm">
              {exploreLinks.map((link) => (
                <li key={link.href}>
                  <Link
                    href={link.href}
                    className="group inline-flex items-center gap-2 text-foreground/75 transition-colors duration-200 hover:text-gold-light"
                  >
                    <span className="h-1 w-1 rounded-full bg-gold/40 transition-transform group-hover:scale-150 group-hover:bg-gold" />
                    {link.label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          {/* Column 3: Support & Legal */}
          <div>
            <h3 className="text-xs font-bold uppercase tracking-[0.25em] text-gold">
              Support & Legal
            </h3>
            <ul className="mt-6 space-y-3.5 text-sm">
              {supportLinks.map((link) => (
                <li key={link.href}>
                  <Link
                    href={link.href}
                    className="group inline-flex items-center gap-2 text-foreground/75 transition-colors duration-200 hover:text-gold-light"
                  >
                    <span className="h-1 w-1 rounded-full bg-gold/40 transition-transform group-hover:scale-150 group-hover:bg-gold" />
                    {link.label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          {/* Column 4: Private Concierge Desk */}
          <div className="space-y-6">
            <div className="rounded-2xl border border-gold/20 bg-black/40 p-6 backdrop-blur-md space-y-4 shadow-lg">
              <h3 className="text-xs font-bold uppercase tracking-[0.25em] text-gold flex items-center gap-2">
                <Crown className="size-3.5 text-gold" />
                Private Concierge
              </h3>

              <p className="text-xs leading-relaxed text-muted">
                For membership enquiries, corporate accounts, or private concierge requests:
              </p>

              <div className="space-y-2.5 pt-1 text-xs">
                {site.email && (
                  <a
                    href={`mailto:${site.email}`}
                    className="flex items-center gap-2.5 font-serif text-sm text-gold-light transition-colors hover:text-white hover:underline"
                  >
                    <Mail className="size-4 text-gold shrink-0" />
                    {site.email}
                  </a>
                )}

                {site.phone && (
                  <div className="flex items-center gap-2.5 text-foreground/80">
                    <Phone className="size-4 text-gold/80 shrink-0" />
                    <span>{site.phone}</span>
                  </div>
                )}

                {site.address && (
                  <div className="flex items-center gap-2.5 text-muted">
                    <MapPin className="size-4 text-gold/70 shrink-0" />
                    <span>{site.address}</span>
                  </div>
                )}
              </div>
            </div>

            {/* Social Links */}
            <div>
              <h4 className="text-[10px] font-bold uppercase tracking-[0.28em] text-muted">
                Connect With Us
              </h4>
              <ul className="mt-3 flex gap-3">
                {socialLinks.map((item) => {
                  const Icon = item.icon;
                  return (
                    <li key={item.name}>
                      <a
                        href={item.href}
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label={item.name}
                        className="flex size-10 items-center justify-center rounded-full border border-gold/20 bg-black/50 text-foreground/80 transition-all duration-300 hover:border-gold hover:bg-gold/15 hover:text-gold-light hover:scale-110 shadow-[0_0_10px_rgba(212,175,55,0.1)]"
                      >
                        <Icon className="size-4" strokeWidth={1.5} />
                      </a>
                    </li>
                  );
                })}
              </ul>
            </div>
          </div>
        </div>

        {/* Bottom Gilded Copyright Bar */}
        <div className="mt-16 flex flex-col gap-4 border-t border-line/60 pt-8 text-xs text-muted sm:flex-row sm:items-center sm:justify-between">
          <div className="flex items-center gap-2">
            <Sparkles className="size-3.5 text-gold shrink-0" />
            <span>Illustrative partner privileges. Certified Ceylon Rewards platform.</span>
          </div>

          <div className="flex flex-wrap items-center gap-6 text-muted">
            <Link href="/privacy" className="hover:text-gold transition-colors">
              Privacy Policy
            </Link>
            <Link href="/terms" className="hover:text-gold transition-colors">
              Terms of Service
            </Link>
            <p>© 2026 Ceylon Rewards. All rights reserved.</p>
          </div>
        </div>
      </Container>
    </footer>
  );
}
