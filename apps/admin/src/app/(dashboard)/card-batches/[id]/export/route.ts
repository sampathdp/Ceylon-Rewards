import { NextResponse, type NextRequest } from "next/server";
import { adminPostRaw } from "@/lib/api/server";
import { can, requireSession } from "@/lib/auth/session";

/**
 * Proxies the one-time manufacturer CSV. The ticket arrives from a same-origin form post;
 * the API redeems it once, binds it to this admin and audits the export.
 */
export async function POST(request: NextRequest, ctx: RouteContext<"/card-batches/[id]/export">) {
  // Behind the web app's /admin rewrite, the public host is in x-forwarded-host. With
  // Referrer-Policy: no-referrer browsers send `Origin: null` on form posts, so fall back to
  // Sec-Fetch-Site, which the browser sets and scripts cannot forge.
  const origin = request.headers.get("origin");
  const host = request.headers.get("x-forwarded-host") ?? request.headers.get("host");
  const fetchSite = request.headers.get("sec-fetch-site");
  const sameOrigin =
    origin === null || origin === "null"
      ? fetchSite === null || fetchSite === "same-origin"
      : URL.canParse(origin) && new URL(origin).host === host;
  if (!sameOrigin) {
    return NextResponse.json({ error: "Cross-origin request refused." }, { status: 403 });
  }

  const session = await requireSession();
  if (!can(session, "cards.export")) {
    return NextResponse.json({ error: "You cannot export card batches." }, { status: 403 });
  }

  const { id } = await ctx.params;
  const form = await request.formData();
  const ticket = String(form.get("ticket") ?? "");

  let upstream: Response;
  try {
    upstream = await adminPostRaw(`/admin/card-batches/${encodeURIComponent(id)}/export`, {
      ticket,
    });
  } catch (error) {
    console.error("Card batch export failed", error);
    return NextResponse.json({ error: "The service is unreachable. Try again." }, { status: 502 });
  }

  if (!upstream.ok) {
    const problem = (await upstream.json().catch(() => ({}))) as { detail?: string };
    return NextResponse.json(
      { error: problem.detail ?? "Export failed." },
      { status: upstream.status },
    );
  }

  return new NextResponse(upstream.body, {
    headers: {
      "Content-Type": "text/csv; charset=UTF-8",
      "Content-Disposition": upstream.headers.get("content-disposition") ?? "attachment",
      "Cache-Control": "no-store",
    },
  });
}
