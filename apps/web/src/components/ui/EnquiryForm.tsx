"use client";

import { useState } from "react";
import { CheckCircle2 } from "lucide-react";
import { Button } from "@/components/ui/Button";

export type Field = {
  name: string;
  label: string;
  type?: "text" | "email" | "tel" | "textarea";
  required?: boolean;
  half?: boolean;
};

type Props = { fields: Field[]; submitLabel: string; successTitle: string; successBody: string };

const input =
  "w-full rounded-2xl border bg-surface px-5 py-4 text-base outline-none transition-colors placeholder:text-muted/60 hover:border-line-strong focus:border-gold aria-[invalid=true]:border-red-400/70";

/** Front-end only: validates and shows success. Wire `onSubmit` to an API/Supabase later. */
export function EnquiryForm({ fields, submitLabel, successTitle, successBody }: Props) {
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [status, setStatus] = useState<"idle" | "sending" | "done">("idle");

  async function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const data = new FormData(e.currentTarget);
    const next: Record<string, string> = {};
    for (const f of fields) {
      const v = String(data.get(f.name) ?? "").trim();
      if (f.required && !v) next[f.name] = "This field is required.";
      else if (f.type === "email" && v && !/^\S+@\S+\.\S+$/.test(v))
        next[f.name] = "Enter a valid email address.";
    }
    setErrors(next);
    if (Object.keys(next).length) return;
    setStatus("sending");
    await new Promise((r) => setTimeout(r, 700));
    setStatus("done");
  }

  if (status === "done") {
    return (
      <div role="status" className="rounded-3xl border border-gold/40 bg-gold/5 p-10 text-center">
        <CheckCircle2 aria-hidden className="mx-auto size-12 text-gold" strokeWidth={1.25} />
        <h3 className="mt-5 font-serif text-3xl font-medium">{successTitle}</h3>
        <p className="mt-2 text-muted">{successBody}</p>
      </div>
    );
  }

  return (
    <form onSubmit={onSubmit} noValidate className="grid gap-5 sm:grid-cols-2">
      {fields.map((f) => {
        const err = errors[f.name];
        const id = `f-${f.name}`;
        const common = {
          id,
          name: f.name,
          "aria-invalid": !!err,
          "aria-describedby": err ? `${id}-err` : undefined,
          required: f.required,
          className: `${input} ${err ? "border-red-400/70" : "border-line"}`,
        };
        return (
          <div key={f.name} className={f.half ? "" : "sm:col-span-2"}>
            <label
              htmlFor={id}
              className="mb-2 block text-[11px] font-semibold uppercase tracking-[0.22em] text-muted"
            >
              {f.label}
              {f.required && (
                <span aria-hidden className="text-gold">
                  {" "}
                  *
                </span>
              )}
            </label>
            {f.type === "textarea" ? (
              <textarea rows={5} {...common} />
            ) : (
              <input type={f.type ?? "text"} {...common} />
            )}
            {err && (
              <p id={`${id}-err`} className="mt-2 text-sm text-red-300">
                {err}
              </p>
            )}
          </div>
        );
      })}
      <div className="sm:col-span-2">
        <Button type="submit" size="lg" arrow disabled={status === "sending"}>
          {status === "sending" ? "Sending…" : submitLabel}
        </Button>
      </div>
    </form>
  );
}
