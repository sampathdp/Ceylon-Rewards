import { fetchMyPhoto } from "@/lib/auth/customer-server";

/**
 * Same-origin proxy for the signed-in customer's own profile photo. The photo lives on a
 * private disk behind the API; the browser's session cookie is forwarded, so it can only
 * ever return the caller's own picture. Never cached by browsers or shared caches.
 */
export async function GET() {
  const upstream = await fetchMyPhoto();
  if (!upstream) return new Response(null, { status: 404 });

  return new Response(upstream.body, {
    headers: {
      "Content-Type": "image/jpeg",
      "Cache-Control": "private, no-store",
      "X-Content-Type-Options": "nosniff",
    },
  });
}
