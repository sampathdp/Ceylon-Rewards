"use client";

import { ThreeCardCanvas } from "@/components/3d/ThreeCardCanvas";

type Props = {
  side?: "front" | "back";
  className?: string;
  priority?: boolean;
  flippable?: boolean;
  showFlipHint?: boolean;
};

/**
 * Ultra-luxury Ceylon Rewards Membership Card rendered in genuine Three.js WebGL 3D.
 */
export function MembershipCard({
  className = "",
  flippable = true,
  showFlipHint = true,
}: Props) {
  return (
    <div className={`relative ${className}`}>
      <ThreeCardCanvas
        tierLabel="SIGNATURE PASS"
        membershipNo="CR · 2026 · VIP · 9012"
        flippable={flippable}
        showFlipHint={showFlipHint}
      />
    </div>
  );
}
