import Link from "next/link";
import Image from "next/image";
import { Camera, Globe, Play, Link2, Sparkles, ArrowRight } from "lucide-react";
import { Container } from "@/components/ui/Container";
import { Logo } from "./Logo";
import { site } from "@/lib/data/site";
import { images } from "@/lib/images";

const explore = [
  { href: "/partners", label: "Partners" },
  { href: "/offers", label: "Offers" },
  { href: "/membership", label: "Membership" },
  { href: "/about", label: "About" },
];

const support = [
  { href: "/membership#faq", label: "FAQ" },
  { href: "/contact", label: "Concierge & Contact" },
  { href: "/become-a-partner", label: "Partner Acquisition" },
  { href: "/terms", label: "Terms of Membership" },
  { href: "/privacy", label: "Privacy Policy" },
];

const socialIcons = {
  Instagram: Camera,
  Facebook: Globe,
  YouTube: Play,
  LinkedIn: Link2,
} as const;

function Column({
  title,
  links,
}: {
  title: string;
  links: { href: string; label: string }[];
}) {
  return (
    <div>
      <h2 className="text-[11px] font-semibold uppercase tracking-[0.3em] text-gold">
        {title}
      </h2>
      <ul className="mt-6 space-y-3.5">
        {links.map((l) => (
          <li key={l.href + l.label}>
            <Link
              href={l.href}
              className="text-[14px] text-foreground/75 transition-colors duration-300 hover:text-gold-light"
            >
              {l.label}
            </Link>
          </li>
        ))}
      </ul>
    </div>
  );
}

export function Footer() {
  return (
    <footer className="relative mt-32 border-t border-line/80 bg-[#060504]">
      {/* Subtle top gold accent line */}
      <div
        aria-hidden="true"
        className="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-gold/40 to-transparent"
      />

      <Container className="py-20 lg:py-24">
        <div className="grid gap-14 lg:grid-cols-[1.5fr_1fr_1fr_1.2fr]">
          {/* Brand Column */}
          <div>
            <div className="mb-6 flex items-center gap-3">
              <Image
                src={images.brand.logo}
                alt="Ceylon Rewards lion emblem"
                width={160}
                height={150}
                className="h-16 w-auto object-contain [mask-image:radial-gradient(closest-side,#000_75%,transparent_100%)] opacity-90"
              />
            </div>
            <Logo />
            <p className="mt-5 max-w-sm font-serif text-2xl italic leading-relaxed text-foreground/80">
              &ldquo;{site.tagline}&rdquo;
            </p>
            <p className="mt-4 max-w-xs text-xs leading-relaxed text-muted">
              The premier private lifestyle membership club connecting discerning individuals
              with Sri Lanka&apos;s finest institutions.
            </p>
          </div>

          <Column title="Explore" links={explore} />
          <Column title="Support & Legal" links={support} />

          {/* Concierge & Newsletter */}
          <div>
            <h2 className="text-[11px] font-semibold uppercase tracking-[0.3em] text-gold">
              Private Concierge
            </h2>
            <p className="mt-5 text-sm text-foreground/80">
              For corporate memberships, concierge queries or partner inquiries:
            </p>
            <a
              href={`mailto:${site.email}`}
              className="mt-2.5 inline-block font-serif text-lg text-gold-light hover:underline"
            >
              {site.email}
            </a>

            <div className="mt-8">
              <h3 className="text-[10px] font-semibold uppercase tracking-[0.28em] text-muted">
                Connect With Us
              </h3>
              <ul className="mt-3.5 flex gap-2.5">
                {site.social.map((s) => {
                  const Icon = socialIcons[s.name as keyof typeof socialIcons];
                  return (
                    <li key={s.name}>
                      <a
                        href={s.href}
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label={s.name}
                        className="flex size-10 items-center justify-center rounded-full border border-line-strong text-foreground/80 transition-all duration-300 hover:border-gold hover:bg-gold/10 hover:text-gold-light hover:scale-105"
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
            <Sparkles className="size-3 text-gold/80" />
            <span>Illustrative partner privileges. Certified Ceylon Rewards platform.</span>
          </div>
          <p>© 2026 Ceylon Rewards. All rights reserved.</p>
        </div>
      </Container>
    </footer>
  );
}
