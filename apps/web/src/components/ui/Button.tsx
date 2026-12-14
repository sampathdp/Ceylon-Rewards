import type Link from "next/link";
import { SiteLink } from "@/components/site-pages/SiteLinks";
import { ArrowRight } from "lucide-react";
import type { ComponentProps, ReactNode } from "react";

type Variant = "gold" | "outline" | "ghost" | "dark";
type Size = "sm" | "md" | "lg";

const base =
  "group relative inline-flex items-center justify-center gap-2.5 rounded-full font-semibold tracking-wider whitespace-nowrap transition-all duration-500 ease-[var(--ease-luxe)] active:scale-[0.98] disabled:pointer-events-none disabled:opacity-40 overflow-hidden";

const variants: Record<Variant, string> = {
  gold: "bg-gold-gradient text-[#0a0a0a] shadow-[0_8px_30px_-10px_rgba(212,175,55,0.65)] hover:shadow-[0_12px_40px_-8px_rgba(212,175,55,0.85)] hover:scale-[1.02]",
  outline:
    "border border-line-strong bg-surface/40 backdrop-blur-md text-foreground hover:border-gold hover:bg-gold/10 hover:text-white",
  ghost: "text-gold-light hover:text-white hover:bg-gold/10",
  dark: "bg-[#0a0a0a] border border-gold/30 text-foreground hover:bg-black hover:border-gold/60",
};

const sizes: Record<Size, string> = {
  sm: "h-10 px-5 text-[12px] uppercase tracking-[0.14em]",
  md: "h-12 px-7 text-[13px] uppercase tracking-[0.16em]",
  lg: "h-14 px-9 text-[14px] uppercase tracking-[0.18em]",
};

type Props = {
  variant?: Variant;
  size?: Size;
  arrow?: boolean;
  className?: string;
  children: ReactNode;
} & (
  | ({ href: string } & Omit<ComponentProps<typeof Link>, "href" | "className" | "children">)
  | ({ href?: undefined } & ComponentProps<"button">)
);

export function Button({
  variant = "gold",
  size = "md",
  arrow,
  className = "",
  children,
  ...rest
}: Props) {
  const cls = `${base} ${variants[variant]} ${sizes[size]} ${className}`;
  const content = (
    <>
      {/* Subtle metallic reflection sweep on gold variant */}
      {variant === "gold" && (
        <span
          aria-hidden="true"
          className="pointer-events-none absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/30 to-transparent transition-transform duration-700 ease-in-out group-hover:translate-x-full"
        />
      )}
      <span className="relative z-10 flex items-center gap-2">
        {children}
        {arrow && (
          <ArrowRight
            aria-hidden="true"
            className="size-3.5 transition-transform duration-300 group-hover:translate-x-1"
            strokeWidth={2}
          />
        )}
      </span>
    </>
  );

  if ("href" in rest && rest.href !== undefined) {
    const { href, ...linkRest } = rest as { href: string } & Omit<
      ComponentProps<typeof Link>,
      "href"
    >;
    return (
      <SiteLink href={href} className={cls} {...linkRest}>
        {content}
      </SiteLink>
    );
  }

  const { href: _h, ...btn } = rest as ComponentProps<"button"> & { href?: undefined };
  void _h;
  return (
    <button type="button" className={cls} {...btn}>
      {content}
    </button>
  );
}
