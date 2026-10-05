import type { ReactNode } from "react";
import { Reveal } from "./Reveal";

type Props = {
  eyebrow?: string;
  title: ReactNode;
  description?: string;
  align?: "left" | "center";
  as?: "h1" | "h2";
  action?: ReactNode;
  className?: string;
};

export function Eyebrow({ children }: { children: ReactNode }) {
  return (
    <p className="mb-4 inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.32em] text-gold">
      <span aria-hidden className="text-gold text-xs">
        ✦
      </span>
      {children}
    </p>
  );
}

/** Emphasised serif italic word(s) inside a heading */
export function Serif({ children }: { children: ReactNode }) {
  return <em className="font-serif font-medium italic text-gold-gradient">{children}</em>;
}

export function SectionHeading({
  eyebrow,
  title,
  description,
  align = "left",
  as: H = "h2",
  action,
  className = "",
}: Props) {
  const center = align === "center";
  return (
    <Reveal
      className={`flex flex-col gap-6 ${center ? "items-center text-center" : "md:flex-row md:items-end md:justify-between"} ${className}`}
    >
      <div className={center ? "max-w-2xl" : "max-w-2xl"}>
        {eyebrow && <Eyebrow>{eyebrow}</Eyebrow>}
        <H className="font-serif text-balance text-4xl font-semibold leading-[1.08] tracking-tight text-white sm:text-5xl lg:text-[56px]">
          {title}
        </H>
        {description && (
          <p className="mt-5 max-w-xl text-base leading-relaxed text-muted sm:text-lg">
            {description}
          </p>
        )}
      </div>
      {action}
    </Reveal>
  );
}
