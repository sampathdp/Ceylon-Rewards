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

/**
 * Editable text of a main-site section. Every field is optional: a section shows its own Ceylon
 * Rewards copy for anything left out, so the main site passes nothing and organization websites
 * pass what their administrators wrote.
 */
export type SectionCopy = {
  eyebrow?: string | null;
  heading?: string | null;
  /** The gold serif part of the heading. */
  accent?: string | null;
  intro?: string | null;
};

/**
 * A section's copy: what was given, the section's own copy for the rest. Heading and accent go
 * together, so a new heading never ends with the default's gold words.
 */
export function withCopy<T extends object>(
  defaults: T,
  content?: { [K in keyof T]?: T[K] | null } | null,
): T {
  const given = Object.fromEntries(
    Object.entries(content ?? {}).filter(
      ([, v]) => v !== null && v !== undefined && v !== "" && !(Array.isArray(v) && v.length === 0),
    ),
  ) as Partial<T>;
  const out = { ...defaults, ...given };
  if ("heading" in given || "accent" in given) {
    Object.assign(out, {
      heading: given["heading" as keyof T] ?? "",
      accent: given["accent" as keyof T] ?? "",
    });
  }
  return out;
}

/** A heading in the main site's style: plain words, then the gold serif accent. */
export function TwoTone({
  heading,
  accent,
  split = false,
}: {
  heading?: string | null;
  accent?: string | null;
  /** Put the accent on its own line. */
  split?: boolean;
}) {
  return (
    <>
      {heading}
      {heading && accent ? split ? <br /> : " " : null}
      {accent && <Serif>{accent}</Serif>}
    </>
  );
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
