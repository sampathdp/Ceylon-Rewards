"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";

const links = [
  { href: "/account", label: "Overview" },
  { href: "/account/profile", label: "Profile" },
  { href: "/account/membership", label: "Membership" },
  { href: "/account/card", label: "My card" },
  { href: "/account/organizations", label: "Organizations" },
  { href: "/account/business", label: "Business" },
];

export function AccountNav() {
  const pathname = usePathname();

  return (
    <nav
      aria-label="Account"
      className="no-scrollbar -mx-5 mb-12 flex gap-2 overflow-x-auto px-5 sm:mx-0 sm:px-0"
    >
      {links.map((l) => {
        const active = pathname.replace(/\/$/, "") === l.href;
        return (
          <Link
            key={l.href}
            href={l.href}
            aria-current={active ? "page" : undefined}
            className={`flex h-11 shrink-0 items-center rounded-full border px-5 text-sm font-medium transition-colors ${
              active
                ? "border-transparent bg-gold-gradient text-[#14110c]"
                : "border-line text-foreground/80 hover:border-gold hover:text-gold-light"
            }`}
          >
            {l.label}
          </Link>
        );
      })}
    </nav>
  );
}
