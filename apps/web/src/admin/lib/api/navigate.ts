"use client";

import { adminHref } from "@/admin/lib/paths";

let push: ((href: string) => void) | null = null;

/** The admin shell registers the router once; actions use it to move on after a save (a "redirect"). */
export function setNavigator(next: ((href: string) => void) | null): void {
  push = next;
}

/** Go to an admin route written without the /admin prefix, e.g. `/partners/abc`. */
export function adminNavigate(route: string): void {
  const href = adminHref(route);
  if (push) push(href);
  else window.location.assign(href);
}
