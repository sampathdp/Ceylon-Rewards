/**
 * Only http(s), mailto and tel links may come from data we do not control
 * (CODING-STANDARDS §3: validate user URLs before use in href/src).
 */
const SAFE_PROTOCOLS = new Set(["http:", "https:", "mailto:", "tel:"]);

export function isSafeUrl(value: string): boolean {
  try {
    return SAFE_PROTOCOLS.has(new URL(value).protocol);
  } catch {
    return false;
  }
}
