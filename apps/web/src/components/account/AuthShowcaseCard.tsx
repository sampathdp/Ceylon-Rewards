"use client";

import { ThreeCardCanvas } from "@/components/3d/ThreeCardCanvas";

type Props = {
  holderName?: string;
  tierLabel?: string;
  membershipNo?: string;
  className?: string;
  flippable?: boolean;
  showFlipHint?: boolean;
  candidateMode?: boolean;
};

/**
 * Ultra-luxury Ceylon Rewards Membership Card rendered in genuine Three.js WebGL 3D.
 * Features:
 * - 3D beveled rounded metallic card slab geometry
 * - Real-time dynamically embossed cardholder name canvas texture
 * - PBR gold rim & obsidian marble materials
 * - Interactive pointer point light for real-time specular highlights
 * - 3D rotation, floating idle bobbing & 180° flip
 */
export function AuthShowcaseCard(props: Props) {
  return <ThreeCardCanvas {...props} />;
}
