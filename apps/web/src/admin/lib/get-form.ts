import type { FormEvent } from "react";
import { adminHref } from "@/admin/lib/paths";

/**
 * Submit handler for a filter/search form: moves to `basePath?<fields>` inside the panel without a
 * page reload (empty fields are dropped). Filters live in the address so a view can be shared.
 */
export function submitFilters(basePath: string, push: (href: string) => void) {
  return (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    const params = new URLSearchParams();
    for (const [key, value] of new FormData(event.currentTarget)) {
      if (typeof value === "string" && value.trim() !== "") params.set(key, value.trim());
    }
    const text = params.toString();
    push(adminHref(basePath) + (text ? `?${text}` : ""));
  };
}
