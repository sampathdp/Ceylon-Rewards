import type { NextRequest } from "next/server";
import { getSession, setImage } from "@/lib/selfie-store";

export const dynamic = "force-dynamic";

const MAX_LEN = 1_500_000; // ~1.1MB of JPEG
const DATA_URL = /^data:image\/jpeg;base64,[A-Za-z0-9+/=]+$/;

export async function GET(_req: NextRequest, ctx: RouteContext<"/api/selfie-session/[token]">) {
  const { token } = await ctx.params;
  const s = getSession(token);
  if (!s) return Response.json({ status: "expired" }, { status: 404 });
  return Response.json(s.image ? { status: "done", image: s.image } : { status: "waiting" });
}

export async function PUT(req: NextRequest, ctx: RouteContext<"/api/selfie-session/[token]">) {
  const { token } = await ctx.params;
  let image: unknown;
  try {
    ({ image } = await req.json());
  } catch {
    return Response.json({ error: "Invalid body" }, { status: 400 });
  }
  if (typeof image !== "string" || image.length > MAX_LEN || !DATA_URL.test(image)) {
    return Response.json({ error: "Invalid image" }, { status: 400 });
  }
  if (!setImage(token, image)) {
    return Response.json({ error: "Session expired or already used" }, { status: 409 });
  }
  return Response.json({ ok: true });
}
