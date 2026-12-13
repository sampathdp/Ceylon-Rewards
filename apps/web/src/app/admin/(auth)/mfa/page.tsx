import type { Metadata } from "next";
import { MfaView } from "@/admin/views/auth/MfaView";

export const metadata: Metadata = { title: "Verify administrator sign in" };

export default function MfaPage() {
  return <MfaView />;
}
