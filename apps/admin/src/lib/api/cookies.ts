/** Minimal Set-Cookie handling for the server-to-API hop. Pure, so it is unit-tested. */
export type ParsedCookie = { name: string; value: string };

/** Name and raw value of a `Set-Cookie` header line. The value is kept exactly as the API sent it. */
export function parseSetCookie(line: string): ParsedCookie | null {
  const pair = line.split(";", 1)[0] ?? "";
  const index = pair.indexOf("=");
  if (index < 1) return null;
  return { name: pair.slice(0, index).trim(), value: pair.slice(index + 1).trim() };
}

export function cookiesFromResponse(response: Response): Record<string, string> {
  const jar: Record<string, string> = {};
  for (const line of response.headers.getSetCookie()) {
    const cookie = parseSetCookie(line);
    if (cookie) jar[cookie.name] = cookie.value;
  }
  return jar;
}

export function toCookieHeader(jar: Record<string, string>): string {
  return Object.entries(jar)
    .map(([name, value]) => `${name}=${value}`)
    .join("; ");
}
