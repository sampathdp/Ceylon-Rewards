import { useId } from "react";

type Props = React.InputHTMLAttributes<HTMLInputElement> & {
  label: string;
  /** First validation message from the API's 422 `errors` map. */
  error?: string;
  hint?: string;
};

/** Shared input look: a well on the surface, gold ring on focus, red on error. */
export const inputClass =
  "w-full rounded-lg border bg-[var(--bg-3)] px-3 py-2 text-[13.5px] text-[var(--tx-0)] outline-none transition placeholder:text-[var(--tx-3)] focus:border-[var(--ac)] focus:ring-2 focus:ring-[var(--ac-dim)]";

export const labelClass =
  "block text-[11.5px] font-semibold uppercase tracking-[0.06em] text-[var(--tx-2)]";

export function Field({ label, error, hint, className = "", id, ...rest }: Props) {
  const generated = useId();
  const inputId = id ?? generated;
  const describedBy = error ? `${inputId}-error` : hint ? `${inputId}-hint` : undefined;

  return (
    <div className="space-y-1.5">
      <label htmlFor={inputId} className={labelClass}>
        {label}
      </label>
      <input
        {...rest}
        id={inputId}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy}
        className={`${inputClass} ${error ? "border-[var(--bad)]" : "border-[var(--line)]"} ${className}`}
      />
      {error ? (
        <p id={`${inputId}-error`} className="text-xs text-[var(--bad)]">
          {error}
        </p>
      ) : hint ? (
        <p id={`${inputId}-hint`} className="text-xs text-[var(--tx-2)]">
          {hint}
        </p>
      ) : null}
    </div>
  );
}
