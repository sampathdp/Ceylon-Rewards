"use client";

import { useEffect, useState, type FormEvent } from "react";
import { apiFetch } from "@/lib/api/client";
import {
  resubmitApplication,
  submitApplication,
  uploadApplicationDocument,
} from "@/lib/auth/customer-client";

type Field = {
  key: string;
  label: string;
  type: "text" | "date" | "number" | "document";
  required: boolean;
};
type Organization = { name: string; eligibility_fields: Field[]; accepting_applications: boolean };
type Document = { id: string; kind: string; status: string; review_note: string | null };
type Application = {
  id: string;
  reference: string;
  status: string;
  reason: string | null;
  answers: Record<string, string>;
  documents: Document[];
};

export function ApplicationPanel() {
  const [programme, setProgramme] = useState<Organization | null>(null);
  const [application, setApplication] = useState<Application | null>(null);
  const [answers, setAnswers] = useState<Record<string, string>>({});
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");
  const [busy, setBusy] = useState(false);
  const [loaded, setLoaded] = useState(false);

  async function refresh() {
    const [p, a] = await Promise.all([
      apiFetch<{ data: Organization | null }>("/me/organization", {
        credentials: "include",
        cache: "no-store",
      }),
      apiFetch<{ data: Application[] }>("/me/applications", {
        credentials: "include",
        cache: "no-store",
      }),
    ]);
    setProgramme(p.data);
    const latest = a.data[0] ?? null;
    setApplication(latest);
    setAnswers(latest?.answers ?? {});
    setLoaded(true);
  }
  useEffect(() => {
    void Promise.resolve()
      .then(refresh)
      .catch((cause: unknown) => {
        setError(String(cause));
        setLoaded(true);
      });
  }, []);

  async function submit(event: FormEvent) {
    event.preventDefault();
    setBusy(true);
    setError("");
    setSuccess("");
    try {
      if (application?.status === "additional_information_required")
        await resubmitApplication(application.id, answers);
      else await submitApplication(answers);
      await refresh();
      setSuccess("Your application was received.");
    } catch (cause) {
      setError(String(cause));
    } finally {
      setBusy(false);
    }
  }

  async function upload(kind: string, file: File, replaces?: string) {
    if (!application) return;
    setBusy(true);
    setError("");
    setSuccess("");
    try {
      await uploadApplicationDocument(application.id, kind, file, replaces);
      await refresh();
      setSuccess("Document uploaded for review.");
    } catch (cause) {
      setError(String(cause));
    } finally {
      setBusy(false);
    }
  }

  if (!loaded) return <p className="mt-8 text-muted">Loading application…</p>;
  return (
    <section className="mt-8 rounded-3xl border border-line bg-surface p-8">
      <h2 className="font-serif text-2xl">{programme?.name ?? "Membership"} application</h2>
      {application && (
        <div className="mt-3 text-sm">
          <p>
            Reference: <strong>{application.reference}</strong>
          </p>
          <p>
            Status: <strong>{application.status.replaceAll("_", " ")}</strong>
          </p>
          {application.reason && <p className="mt-2">Review note: {application.reason}</p>}
        </div>
      )}
      {error && (
        <p role="alert" className="mt-3 text-red-400">
          {error}
        </p>
      )}
      {success && (
        <p role="status" className="mt-3 text-green-400">
          {success}
        </p>
      )}
      {programme &&
        (!application ||
          application.status === "additional_information_required" ||
          application.status === "rejected") &&
        programme.accepting_applications && (
          <form onSubmit={submit} className="mt-5 grid gap-4">
            {programme.eligibility_fields
              .filter((f) => f.type !== "document")
              .map((field) => (
                <label key={field.key} className="grid gap-1 text-sm">
                  {field.label}
                  <input
                    type={
                      field.type === "date" ? "date" : field.type === "number" ? "number" : "text"
                    }
                    required={field.required}
                    maxLength={500}
                    value={answers[field.key] ?? ""}
                    onChange={(e) => setAnswers({ ...answers, [field.key]: e.target.value })}
                    className="rounded border border-line bg-transparent p-2"
                  />
                </label>
              ))}
            <button
              disabled={busy}
              className="w-fit rounded bg-gold-gradient px-5 py-2 text-black disabled:opacity-50"
            >
              {busy
                ? "Submitting…"
                : application?.status === "additional_information_required"
                  ? "Resubmit information"
                  : "Submit application"}
            </button>
          </form>
        )}
      {application &&
        programme?.eligibility_fields
          .filter((f) => f.type === "document")
          .map((field) => {
            const current = application.documents.find(
              (d) => d.kind === field.key && d.status !== "replaced",
            );
            return (
              <div key={field.key} className="mt-4">
                <p className="text-sm">
                  {field.label}: {current?.status ?? "not uploaded"}
                </p>
                {current?.review_note && (
                  <p className="text-sm text-muted">{current.review_note}</p>
                )}
                {["submitted", "additional_information_required"].includes(application.status) &&
                  (!current || current.status === "rejected") && (
                    <input
                      aria-label={`Upload ${field.label}`}
                      type="file"
                      accept=".pdf,.jpg,.jpeg,.png"
                      disabled={busy}
                      onChange={(e) => {
                        const file = e.target.files?.[0];
                        if (file) void upload(field.key, file, current?.id);
                      }}
                      className="mt-2 text-sm"
                    />
                  )}
              </div>
            );
          })}
    </section>
  );
}
