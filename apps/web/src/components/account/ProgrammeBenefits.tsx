"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { apiFetch } from "@/lib/api/client";

type Partner = { id: string; slug: string; name: string };
type Offer = {
  id: string;
  title: string;
  summary: string | null;
  partner: { slug: string; name: string };
};

export function OrganizationBenefits() {
  const [partners, setPartners] = useState<Partner[]>([]);
  const [offers, setOffers] = useState<Offer[]>([]);
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(true);
  useEffect(() => {
    Promise.all([
      apiFetch<{ data: Partner[] }>("/me/organization/partners", {
        credentials: "include",
        cache: "no-store",
      }),
      apiFetch<{ data: Offer[] }>("/me/organization/offers", {
        credentials: "include",
        cache: "no-store",
      }),
    ])
      .then(([p, o]) => {
        setPartners(p.data);
        setOffers(o.data);
      })
      .catch((cause: unknown) => setError(String(cause)))
      .finally(() => setLoading(false));
  }, []);
  return (
    <section className="mt-8 rounded-3xl border border-line bg-surface p-8">
      <h2 className="font-serif text-2xl">Your organization&apos;s partners and offers</h2>
      {error && (
        <p role="alert" className="mt-3 text-red-400">
          Could not load your organization&apos;s benefits. {error}
        </p>
      )}
      {loading && <p className="mt-3 text-muted">Loading benefits…</p>}
      {!loading && !error && (
        <>
          <div className="mt-5 grid gap-3 sm:grid-cols-2">
            {partners.map((p) => (
              <Link
                key={p.id}
                href={`/partners/${p.slug}`}
                className="rounded border border-line p-3 hover:border-gold"
              >
                {p.name}
              </Link>
            ))}
          </div>
          {partners.length === 0 && (
            <p className="mt-3 text-muted">No partners are currently assigned.</p>
          )}
          <h3 className="mt-6 font-semibold">Current offers</h3>
          <ul className="mt-3 grid gap-3">
            {offers.map((o) => (
              <li key={o.id} className="rounded border border-line p-3">
                <strong>{o.title}</strong>
                <p className="text-sm text-muted">
                  {o.partner.name}
                  {o.summary ? ` · ${o.summary}` : ""}
                </p>
              </li>
            ))}
          </ul>
          {offers.length === 0 && (
            <p className="mt-3 text-muted">No current offers are assigned.</p>
          )}
        </>
      )}
    </section>
  );
}
