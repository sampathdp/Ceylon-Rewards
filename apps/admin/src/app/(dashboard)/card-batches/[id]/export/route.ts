import { NextResponse, type NextRequest } from "next/server";
import { adminPostRaw } from "@/lib/api/server";
import { can, requireSession } from "@/lib/auth/session";

/**
 * Proxies the one-time manufacturer CSV. The ticket arrives from a same-origin form post;
 * the API redeems it once, binds it to this admin and audits the export.
 */
export async function POST(request: NextRequest, ctx: RouteContext<"/card-batches/[id]/export">) {
  const origin = request.headers.get("origin");
  if (origin && origin !== request.nextUrl.origin) {
    return NextResponse.json({ error: "Cross-origin request refused." }, { status: 403 });
  }

  const session = await requireSession();
  if (!can(session, "cards.export")) {
    return NextResponse.json({ error: "You cannot export card batches." }, { status: 403 });
  }

  const { id } = await ctx.params;
  const form = await request.formData();
  const ticket = String(form.get("ticket") ?? "");

  const upstream = await adminPostRaw(`/admin/card-batches/${encodeURIComponent(id)}/export`, {
    ticket,
  });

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
