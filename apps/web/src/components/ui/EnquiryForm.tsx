"use client";

import { useState } from "react";
import { CheckCircle2 } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { ApiError } from "@/lib/api/errors";
import { sendContactMessage, type ContactPayload } from "@/lib/api/contact";

export type Field = {
  name: string;
  label: string;
  type?: "text" | "email" | "tel" | "textarea";
  required?: boolean;
  half?: boolean;
};

type Props = {
  fields: Field[];
  submitLabel: string;
  successTitle: string;
  successBody: string;
  /** `partner_enquiry` forms carry business fields that are folded into the message for the partnerships team. */
  kind?: ContactPayload["kind"];
};

const input =
  "w-full rounded-2xl border bg-surface px-5 py-4 text-base outline-none transition-colors placeholder:text-muted/60 hover:border-line-strong focus:border-gold aria-[invalid=true]:border-red-400/70";

const generalPayload = (v: Record<string, string>) => ({
  name: v.name ?? "",
  email: v.email ?? "",
  phone: v.phone?.replace(/[\s-]/g, "") || undefined,
  subject: v.subject || undefined,
  message: v.message ?? "",
});

/** The API's contact message has name/email/phone/subject/message; business details travel in the message text. */
const partnerPayload = (v: Record<string, string>) => ({
  name: v.contact ?? "",
  email: v.email ?? "",
  phone: v.phone?.replace(/[\s-]/g, "") || undefined,
  subject: `Partner application: ${v.business ?? ""}`.slice(0, 200),
  message: [
    `Business: ${v.business ?? ""}`,
    v.location && `Location: ${v.location}`,
    v.category && `Business type: ${v.category}`,
    v.offer ? `Proposed member offer: ${v.offer}` : "Proposed member offer: not provided",
  ]
    .filter(Boolean)
    .join("\n"),
});

/** Validates for convenience, then sends to the API, which is the authority (it re-validates everything). */
export function EnquiryForm({
  fields,
  submitLabel,
  successTitle,
  successBody,
  kind = "general",
}: Props) {
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [status, setStatus] = useState<"idle" | "sending" | "done">("idle");
  const [failure, setFailure] = useState<string | null>(null);

  async function onSubmit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const data = new FormData(e.currentTarget);
    const next: Record<string, string> = {};
    const values: Record<string, string> = {};
    for (const f of fields) {
      const v = String(data.get(f.name) ?? "").trim();
      values[f.name] = v;
      if (f.required && !v) next[f.name] = "This field is required.";
      else if (f.type === "email" && v && !/^\S+@\S+\.\S+$/.test(v))
        next[f.name] = "Enter a valid email address.";
    }
    setErrors(next);
    if (Object.keys(next).length) return;
    setStatus("sending");
    setFailure(null);
    try {
      await sendContactMessage({
        ...(kind === "partner_enquiry" ? partnerPayload(values) : generalPayload(values)),
        kind,
        website: String(data.get("website") ?? ""),
      });
      setStatus("done");
    } catch (error) {
      setStatus("idle");
      if (error instanceof ApiError && error.status === 422) {
        // Show the API's field messages next to the fields they belong to.
        const fieldErrors: Record<string, string> = {};
        for (const [name, messages] of Object.entries(error.errors))
          fieldErrors[name] = messages[0];
        setErrors(fieldErrors);
        setFailure("Please check the highlighted fields.");
      } else if (error instanceof ApiError && error.status === 429) {
        setFailure(
          "You have sent several messages in a short time. Please try again in a few minutes.",
        );
      } else {
        setFailure("We could not send your message. Please try again, or email us directly.");
      }
    }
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
      {/* Honeypot: invisible to people and assistive tech; bots fill it and are discarded by the API. */}
      <div aria-hidden="true" className="absolute -left-[9999px] h-0 w-0 overflow-hidden">
        <label>
          Website
          <input type="text" name="website" tabIndex={-1} autoComplete="off" />
        </label>
      </div>
      {failure && (
        <p
          role="alert"
          className="sm:col-span-2 rounded-2xl border border-red-400/40 bg-red-400/10 px-5 py-4 text-sm text-red-200"
        >
          {failure}
        </p>
      )}
      <div className="sm:col-span-2">
        <Button type="submit" size="lg" arrow disabled={status === "sending"}>
          {status === "sending" ? "Sending…" : submitLabel}
        </Button>
      </div>
    </form>
  );
}
