import { NextResponse, type NextRequest } from "next/server";

/**
 * Optimistic check only: no session cookie means no point rendering the
 * dashboard. The real validation happens in `requireSession()` and in the API
 * (Next.js docs: Proxy is not a session or authorization layer).
 */
export function proxy(request: NextRequest) {
  const bypass =
    process.env.NODE_ENV === "development" && process.env.ADMIN_DEV_AUTH_BYPASS === "1";
  if (bypass || request.cookies.has("cr_admin_session")) return NextResponse.next();

  const login = request.nextUrl.clone();
  login.pathname = "/login"; // nextUrl adds the /admin basePath back
  login.search = "";
  return NextResponse.redirect(login);
}

export const config = {
  // Everything except the login page, Next internals and static files.
  matcher: ["/((?!login|_next/static|_next/image|favicon.ico|.*\\..*).*)"],
};
