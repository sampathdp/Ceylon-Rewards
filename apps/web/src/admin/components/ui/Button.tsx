import type { ComponentProps } from "react";
import { Loader2 } from "lucide-react";
import Link from "@/admin/components/ui/Link";

type Variant = "primary" | "secondary" | "danger" | "ghost" | "ok";
type Size = "sm" | "md" | "lg";

/** Solid gold for the main action, quiet surfaces for the rest, tinted fills for outcomes. */
const variants: Record<Variant, string> = {
  primary:
    "border border-transparent bg-[var(--ac)] text-[var(--on-ac)] shadow-[0_2px_10px_-2px_var(--ac-line)] hover:brightness-110",
  secondary:
    "border border-[var(--line)] bg-[var(--bg-2)] text-[var(--tx-0)] hover:bg-[var(--bg-3)]",
  danger: "border border-[var(--bad)] bg-[var(--bad-dim)] text-[var(--bad)] hover:brightness-110",
  ok: "border border-[var(--ok)] bg-[var(--ok-dim)] text-[var(--ok)] hover:brightness-110",
  ghost:
    "border border-transparent text-[var(--tx-2)] hover:bg-[var(--bg-2)] hover:text-[var(--tx-0)]",
};

const sizes: Record<Size, string> = {
  sm: "min-h-8 px-2.5 py-1.5 text-[12.5px]",
  md: "min-h-9 px-3.5 py-2 text-[13.5px]",
  lg: "min-h-11 px-[18px] py-2.5 text-sm",
};

type Props = React.ButtonHTMLAttributes<HTMLButtonElement> & {
  variant?: Variant;
  size?: Size;
  loading?: boolean;
};

const base =
  "inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg font-semibold leading-none transition duration-150 hover:-translate-y-px active:translate-y-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--ac)] disabled:pointer-events-none disabled:opacity-50";

/** Button look for anything (links, summaries). */
export function buttonClass(variant: Variant = "primary", size: Size = "md"): string {
  return `${base} ${sizes[size]} ${variants[variant]}`;
}

/** An admin link that looks like a button, for page actions such as "Add customer". */
export function LinkButton({
  variant = "primary",
  size = "md",
  className = "",
  ...rest
}: ComponentProps<typeof Link> & { variant?: Variant; size?: Size }) {
  return <Link {...rest} className={`${buttonClass(variant, size)} ${className}`} />;
}

export function Button({
  variant = "primary",
  size = "md",
  loading = false,
  disabled,
  className = "",
  children,
  ...rest
}: Props) {
  return (
    <button
      {...rest}
      disabled={disabled || loading}
      aria-busy={loading || undefined}
      className={`${buttonClass(variant, size)} ${className}`}
    >
      {loading && <Loader2 className="size-4 animate-spin" aria-hidden />}
      {children}
    </button>
  );
}
