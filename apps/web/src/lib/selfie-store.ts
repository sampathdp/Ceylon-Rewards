/**
 * Short-lived store linking a laptop registration to a phone selfie.
 * In-memory only: fine for `next dev` / a single Node server. On serverless or
 * multiple instances, replace with Redis / a database (same interface).
 */
type Session = { createdAt: number; image: string | null };

const TTL_MS = 10 * 60 * 1000;
const g = globalThis as unknown as { __selfieSessions?: Map<string, Session> };
const sessions = (g.__selfieSessions ??= new Map<string, Session>());

function sweep() {
  const now = Date.now();
  for (const [k, v] of sessions) if (now - v.createdAt > TTL_MS) sessions.delete(k);
}

export function createSession(): string {
  sweep();
  const token = crypto.randomUUID().replace(/-/g, "");
  sessions.set(token, { createdAt: Date.now(), image: null });
  return token;
}

export function getSession(token: string): Session | null {
  sweep();
  return sessions.get(token) ?? null;
}

export function setImage(token: string, image: string): boolean {
  const s = getSession(token);
  if (!s || s.image) return false; // unknown/expired, or already submitted (one-shot)
  s.image = image;
  return true;
}
