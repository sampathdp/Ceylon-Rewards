import type { ComponentProps, ReactNode } from "react";

const inputCls =
  "w-full rounded-2xl border bg-surface px-5 py-4 text-base outline-none transition-colors placeholder:text-muted/60 hover:border-line-strong focus:border-gold aria-[invalid=true]:border-red-400/70";

type Props = Omit<ComponentProps<"input">, "id" | "name"> & {
  name: string;
  label: string;
  error?: string;
  hint?: ReactNode;
};

/** A labelled input with its error and hint wired for screen readers (aria-invalid, aria-describedby). */
export function Field({ name, label, error, hint, required, className = "", ...rest }: Props) {
  const id = `f-${name}`;
  const described = [error ? `${id}-err` : null, hint ? `${id}-hint` : null]
    .filter(Boolean)
    .join(" ");

  return (
    <div className={className}>
      <label
        htmlFor={id}
        className="mb-2 block text-[11px] font-semibold uppercase tracking-[0.22em] text-muted"
      >
        {label}
        {required && (
          <span aria-hidden className="text-gold">
            {" "}
            *
          </span>
        )}
      </label>
      <input
        id={id}
        name={name}
        required={required}
        aria-invalid={error ? true : undefined}
        aria-describedby={described || undefined}
        className={`${inputCls} ${error ? "border-red-400/70" : "border-line"}`}
        {...rest}
      />
      {hint && (
        <p id={`${id}-hint`} className="mt-2 text-xs text-muted">
          {hint}
        </p>
      )}
      {error && (
        <p id={`${id}-err`} className="mt-2 text-sm text-red-300">
          {error}
        </p>
      )}
    </div>
  );
}

/** A form-level message (success or failure), announced to assistive tech. */
export function FormMessage({
  tone,
  children,
}: {
  tone: "error" | "success";
  children: ReactNode;
}) {
  const cls =
    tone === "error"
      ? "border-red-400/40 bg-red-400/10 text-red-200"
      : "border-emerald-400/40 bg-emerald-400/10 text-emerald-200";
  return (
    <p
      role={tone === "error" ? "alert" : "status"}
      className={`rounded-2xl border px-5 py-4 text-sm ${cls}`}
    >
      {children}
    </p>
  );
}
