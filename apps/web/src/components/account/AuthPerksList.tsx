import { CheckCircle2, Shield, Sparkles, UtensilsCrossed, Hotel, Clock } from "lucide-react";

type Props = {
  mode?: "register" | "login";
};

export function AuthPerksList({ mode = "register" }: Props) {
  const perks =
    mode === "register"
      ? [
          {
            icon: Hotel,
            title: "500+ Luxury Partner Sanctuaries",
            desc: "15% to 30% preferential rates at heritage tea bungalows, coastal villas & boutique hotels.",
          },
          {
            icon: UtensilsCrossed,
            title: "Priority Dining & Table Reserves",
            desc: "Complimentary welcome pours, chef amuses & prime table holds in Colombo & Galle Fort.",
          },
          {
            icon: Sparkles,
            title: "Instant Digital Pass Issuance",
            desc: "Add straight to your smartphone. Frictionless contactless QR validation on arrival.",
          },
        ]
      : [
          {
            icon: Shield,
            title: "Zero-Vulnerability Verification",
            desc: "Instant SMS passcodes eliminate password exposure and public network risks.",
          },
          {
            icon: Clock,
            title: "Instant QR Pass Generation",
            desc: "Access your one-time digital pass in seconds for seamless partner recognition.",
          },
          {
            icon: Sparkles,
            title: "Island-Wide Concierge Privileges",
            desc: "Active booking coordination and priority recognition across the island circle.",
          },
        ];

  return (
    <div className="mt-8 space-y-4">
      <div className="grid gap-3.5">
        {perks.map((p, idx) => {
          const Icon = p.icon;
          return (
            <div
              key={idx}
              className="flex items-start gap-3.5 rounded-2xl border border-gold/15 bg-gradient-to-r from-gold/[0.04] to-transparent p-3.5 backdrop-blur-md transition-all duration-300 hover:border-gold/30 hover:bg-gold/[0.08]"
            >
              <span className="flex size-8 shrink-0 items-center justify-center rounded-xl border border-gold/30 bg-gold/10 text-gold-light shadow-[0_0_12px_rgba(212,175,55,0.2)]">
                <Icon className="size-4" strokeWidth={1.8} />
              </span>
              <div>
                <h4 className="text-xs font-semibold tracking-wide text-neutral-200">
                  {p.title}
                </h4>
                <p className="mt-0.5 text-[11px] leading-relaxed text-neutral-400">
                  {p.desc}
                </p>
              </div>
            </div>
          );
        })}
      </div>

      {/* Concierge & Security Trust Seal */}
      <div className="flex items-center justify-between border-t border-gold/15 pt-4 text-[11px] text-neutral-400">
        <span className="flex items-center gap-1.5">
          <CheckCircle2 className="size-3.5 text-gold" />
          <span>256-Bit SSL Encrypted Session</span>
        </span>
        <span className="text-neutral-500">·</span>
        <span>Dedicated Island Concierge</span>
      </div>
    </div>
  );
}
