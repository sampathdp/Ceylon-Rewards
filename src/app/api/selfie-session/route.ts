import { createSession } from "@/lib/selfie-store";

export const dynamic = "force-dynamic";

export async function POST() {
  return Response.json({ token: createSession() });
}
