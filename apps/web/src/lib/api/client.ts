import { ApiError, type Problem } from "./errors";

type Options = Omit<RequestInit, "body" | "method"> & {
  method?: "GET" | "POST" | "PUT" | "PATCH" | "DELETE";
  body?: unknown;
  /** Base URL override; defaults to the server-internal URL on the server, public URL in the browser. */
  baseUrl?: string;
};

function resolveBaseUrl(): string {
  const url =
    typeof window === "undefined"
      ? (process.env.API_INTERNAL_URL ?? process.env.NEXT_PUBLIC_API_URL)
      : process.env.NEXT_PUBLIC_API_URL;
  if (!url)
    throw new Error("API base URL is not configured (NEXT_PUBLIC_API_URL / API_INTERNAL_URL).");
  return url;
}

function trimTrailingSlash(url: string): string {
  return url.replace(/\/+$/, "");
}

/**
 * Typed fetch wrapper: the only place that talks to the API.
 * Maps problem+json failures to ApiError and never swallows them.
 */
export async function apiFetch<T>(path: string, options: Options = {}): Promise<T> {
  const { body, baseUrl, method = "GET", headers, ...init } = options;

  const response = await fetch(`${trimTrailingSlash(baseUrl ?? resolveBaseUrl())}${path}`, {
    ...init,
    method,
    headers: {
      Accept: "application/json",
      // FormData sets its own multipart boundary header; everything else is JSON.
      ...(body === undefined || body instanceof FormData
        ? {}
        : { "Content-Type": "application/json" }),
      ...headers,
    },
    body: body === undefined ? undefined : body instanceof FormData ? body : JSON.stringify(body),
  });

  if (response.status === 204) return undefined as T;

  const payload: unknown = await response.json().catch(() => null);

  if (!response.ok) {
    throw new ApiError(response.status, (payload ?? {}) as Problem);
  }

  return payload as T;
}
