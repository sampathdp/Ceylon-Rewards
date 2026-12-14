import { useId, type ReactNode } from "react";
import { AlertTriangle, CheckCircle2, Info, XCircle } from "lucide-react";
import { inputClass, labelClass } from "@/admin/components/ui/Field";

type Tone = "bad" | "ok" | "warn" | "info";

const alertTones: Record<Tone, { fg: string; bg: string; Icon: typeof Info }> = {
  bad: { fg: "var(--bad)", bg: "var(--bad-dim)", Icon: XCircle },
  ok: { fg: "var(--ok)", bg: "var(--ok-dim)", Icon: CheckCircle2 },
  warn: { fg: "var(--warn)", bg: "var(--warn-dim)", Icon: AlertTriangle },
  info: { fg: "var(--info)", bg: "var(--info-dim)", Icon: Info },
};

/** Inline banner for errors, confirmations and warnings. */
export function Alert({
  tone = "bad",
  children,
  className = "",
}: {
  tone?: Tone;
  children: ReactNode;
  className?: string;
}) {
  const t = alertTones[tone];
  return (
    <div
      role={tone === "bad" ? "alert" : "status"}
      className={`flex items-start gap-2.5 rounded-lg border px-3 py-2.5 text-[12.5px] leading-5 ${className}`}
      style={{ color: t.fg, background: t.bg, borderColor: t.fg }}
    >
      <t.Icon className="mt-0.5 size-4 shrink-0" aria-hidden />
      <div className="min-w-0 text-[var(--tx-0)]">{children}</div>
    </div>
  );
}

type FormCardProps = Omit<React.FormHTMLAttributes<HTMLFormElement>, "action"> & {
  action?: React.FormHTMLAttributes<HTMLFormElement>["action"];
  /** Buttons, right-aligned in the card footer. */
  footer?: ReactNode;
  /** Shown at the top of the card, above the sections. */
  banner?: ReactNode;
  width?: "sm" | "md" | "lg";
  children: ReactNode;
};

const widths = { sm: "max-w-md", md: "max-w-2xl", lg: "max-w-4xl" };

/** A form as one card: optional banner, sections separated by rules, footer bar with the actions. */
export function FormCard({
  footer,
  banner,
  width = "md",
  className = "",
  children,
  ...rest
}: FormCardProps) {
  return (
    <form
      {...rest}
      className={`adm-card overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--bg-1)] shadow-[var(--sh-1)] ${widths[width]} ${className}`}
    >
      {banner && <div className="px-5 pt-5">{banner}</div>}
      <div className="divide-y divide-[var(--line-soft)]">{children}</div>
      {footer && (
        <div className="flex flex-wrap items-center justify-end gap-2 border-t border-[var(--line)] bg-[var(--bg-2)]/40 px-5 py-3.5">
          {footer}
        </div>
      )}
    </form>
  );
}

/** One titled block inside a FormCard: gold eyebrow heading, two-column grid on wider screens. */
export function FormSection({
  title,
  sub,
  cols = 2,
  children,
}: {
  title?: string;
  sub?: ReactNode;
  cols?: 1 | 2;
  children: ReactNode;
}) {
  return (
    <section className="px-5 py-5">
      {title && (
        <header className="mb-4">
          <h2 className="text-[11px] font-bold uppercase tracking-[0.08em] text-[var(--ac-bright)]">
            {title}
          </h2>
          {sub && <p className="mt-1 text-[12px] text-[var(--tx-2)]">{sub}</p>}
        </header>
      )}
      <div className={`grid gap-4 ${cols === 2 ? "sm:grid-cols-2" : ""}`}>{children}</div>
    </section>
  );
}

/** Spans both columns of a FormSection grid. */
export function Full({ children }: { children: ReactNode }) {
  return <div className="sm:col-span-2">{children}</div>;
}

function Messages({ id, error, hint }: { id: string; error?: string; hint?: ReactNode }) {
  if (error)
    return (
      <p id={`${id}-error`} className="text-xs text-[var(--bad)]">
        {error}
      </p>
    );
  if (hint)
    return (
      <p id={`${id}-hint`} className="text-xs text-[var(--tx-2)]">
        {hint}
      </p>
    );
  return null;
}

type SelectProps = React.SelectHTMLAttributes<HTMLSelectElement> & {
  label: string;
  error?: string;
  hint?: ReactNode;
};

export function SelectField({
  label,
  error,
  hint,
  id,
  className = "",
  children,
  ...rest
}: SelectProps) {
  const generated = useId();
  const fieldId = id ?? generated;
  return (
    <div className="space-y-1.5">
      <label htmlFor={fieldId} className={labelClass}>
        {label}
      </label>
      <div className="relative">
        <select
          {...rest}
          id={fieldId}
          aria-invalid={error ? true : undefined}
          aria-describedby={error ? `${fieldId}-error` : hint ? `${fieldId}-hint` : undefined}
          className={`${inputClass} cursor-pointer appearance-none pr-9 ${error ? "border-[var(--bad)]" : "border-[var(--line)]"} ${className}`}
        >
          {children}
        </select>
        <svg
          className="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-[var(--tx-2)]"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          strokeWidth="2"
          aria-hidden
        >
          <path d="m6 9 6 6 6-6" />
        </svg>
      </div>
      <Messages id={fieldId} error={error} hint={hint} />
    </div>
  );
}

type TextareaProps = React.TextareaHTMLAttributes<HTMLTextAreaElement> & {
  label: string;
  error?: string;
  hint?: ReactNode;
};

export function TextareaField({
  label,
  error,
  hint,
  id,
  className = "",
  rows = 4,
  ...rest
}: TextareaProps) {
  const generated = useId();
  const fieldId = id ?? generated;
  return (
    <div className="space-y-1.5">
      <label htmlFor={fieldId} className={labelClass}>
        {label}
      </label>
      <textarea
        {...rest}
        id={fieldId}
        rows={rows}
        aria-invalid={error ? true : undefined}
        aria-describedby={error ? `${fieldId}-error` : hint ? `${fieldId}-hint` : undefined}
        className={`${inputClass} resize-y leading-6 ${error ? "border-[var(--bad)]" : "border-[var(--line)]"} ${className}`}
      />
      <Messages id={fieldId} error={error} hint={hint} />
    </div>
  );
}

type CheckProps = Omit<React.InputHTMLAttributes<HTMLInputElement>, "type"> & {
  label: ReactNode;
  description?: ReactNode;
};

/** A checkbox as a selectable tile: border turns gold when ticked. */
export function CheckField({ label, description, id, className = "", ...rest }: CheckProps) {
  const generated = useId();
  const fieldId = id ?? generated;
  return (
    <label
      htmlFor={fieldId}
      className={`flex cursor-pointer items-start gap-3 rounded-lg border border-[var(--line)] bg-[var(--bg-3)] px-3 py-2.5 text-[13px] transition-colors hover:border-[var(--ac-line)] has-[:checked]:border-[var(--ac-line)] has-[:checked]:bg-[var(--ac-dim)] ${className}`}
    >
      <input
        {...rest}
        id={fieldId}
        type="checkbox"
        className="mt-0.5 size-4 shrink-0 accent-[var(--ac)]"
      />
      <span className="min-w-0">
        <span className="font-medium text-[var(--tx-0)]">{label}</span>
        {description && (
          <span className="mt-0.5 block text-xs text-[var(--tx-2)]">{description}</span>
        )}
      </span>
    </label>
  );
}

/** Error text under a group of checkboxes. */
export function GroupError({ children }: { children?: string }) {
  return children ? <p className="text-xs text-[var(--bad)]">{children}</p> : null;
}
