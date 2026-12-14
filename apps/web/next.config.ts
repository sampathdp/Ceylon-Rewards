import type { NextConfig } from "next";

type RemotePattern = NonNullable<NonNullable<NextConfig["images"]>["remotePatterns"]>[number];

// Static export is only for the FTP deploy (set STATIC_EXPORT=1 in CI).
// It can't coexist with the API routes, so local dev stays a normal server.
const isExport = process.env.STATIC_EXPORT === "1";

/** Origin (scheme + host) of the API, for the CSP connect-src directive. */
function apiOrigin(): string | null {
  try {
    return new URL(process.env.NEXT_PUBLIC_API_URL ?? "").origin;
  } catch {
    return null;
  }
}

/** Origin of the media CDN / public media disk (partner and offer images), if configured. */
function mediaOrigin(): string | null {
  try {
    return new URL(process.env.NEXT_PUBLIC_MEDIA_URL ?? "").origin;
  } catch {
    return null;
  }
}

/**
 * Content-Security-Policy in REPORT-ONLY mode: the browser logs violations to the console but
 * blocks nothing, so it cannot break the site. Next.js needs inline scripts/styles today
 * ('unsafe-inline') and MediaPipe needs WebAssembly ('wasm-unsafe-eval'). Review the console
 * on every page (home, directory, registration with camera) and then switch the header name to
 * `Content-Security-Policy` (ideally with nonces, dropping 'unsafe-inline'). See SECURITY-ARCHITECTURE §8.
 */
function contentSecurityPolicy(): string {
  const connect = ["'self'", apiOrigin()].filter(Boolean).join(" ");

  return [
    "default-src 'self'",
    "script-src 'self' 'unsafe-inline' 'wasm-unsafe-eval'",
    "style-src 'self' 'unsafe-inline'",
    ["img-src 'self' data: blob: https://images.unsplash.com", mediaOrigin(), apiOrigin()]
      .filter(Boolean)
      .join(" "),
    "font-src 'self' data:",
    `connect-src ${connect}`,
    "worker-src 'self' blob:",
    "media-src 'self' blob:",
    "object-src 'none'",
    "base-uri 'self'",
    "form-action 'self'",
    "frame-ancestors 'none'",
  ].join("; ");
}

/**
 * Admin panel CSP, ENFORCED: it only ever talks to its own origin (the Laravel API is reached at
 * /api/v1 on the same domain). Keep in sync with the /admin block in public/.htaccess.
 * Next.js needs inline scripts/styles today ('unsafe-inline').
 */
const adminContentSecurityPolicy = [
  "default-src 'self'",
  "script-src 'self' 'unsafe-inline'",
  "style-src 'self' 'unsafe-inline'",
  "img-src 'self' data: blob:",
  "font-src 'self' data:",
  "connect-src 'self'",
  "object-src 'none'",
  "base-uri 'self'",
  "form-action 'self'",
  "frame-ancestors 'none'",
].join("; ");

/** next/image only optimises hosts it is told about; the media origin comes from the environment. */
function mediaPatterns(): RemotePattern[] {
  try {
    const u = new URL(process.env.NEXT_PUBLIC_MEDIA_URL ?? "");
    return [
      {
        protocol: u.protocol === "http:" ? "http" : "https",
        hostname: u.hostname,
        ...(u.port && { port: u.port }),
      },
    ];
  } catch {
    return [];
  }
}

const nextConfig: NextConfig = {
  ...(isExport && {
    output: "export",
    trailingSlash: true,
    // The export build reads every partner and category from the live API on shared hosting, which
    // fails some requests under a burst of parallel calls: build fewer pages at once, and retry a
    // page whose API call failed before failing the build.
    experimental: { staticGenerationMaxConcurrency: 2, staticGenerationRetryCount: 3 },
  }),
  poweredByHeader: false,
  images: {
    // The default image optimizer needs a server.
    unoptimized: isExport,
    qualities: [75, 92],
    formats: ["image/avif", "image/webp"],
    remotePatterns: [{ protocol: "https", hostname: "images.unsplash.com" }, ...mediaPatterns()],
  },
  // Local dev only: the browser calls /api/v1 on this origin (as it does on the live host, where
  // Apache routes it to Laravel), so the admin session cookie stays same-origin. See
  // docs/deployment for the production equivalent in public/.htaccess.
  ...(!isExport && {
    async rewrites() {
      const api = (process.env.API_INTERNAL_URL ?? "http://127.0.0.1:8000/api/v1").replace(
        /\/+$/,
        "",
      );
      return [{ source: "/api/v1/:path*", destination: `${api}/:path*` }];
    },
  }),
  // Response headers need a server; the static export gets the same ones from public/.htaccess.
  ...(!isExport && {
    async headers() {
      return [
        {
          source: "/:path*",
          headers: [
            { key: "X-Content-Type-Options", value: "nosniff" },
            { key: "X-Frame-Options", value: "DENY" },
            { key: "Referrer-Policy", value: "strict-origin-when-cross-origin" },
            // The camera is only needed for the selfie step; nothing else on the site may use it.
            { key: "Permissions-Policy", value: "camera=(self), microphone=(), geolocation=()" },
            { key: "Strict-Transport-Security", value: "max-age=31536000; includeSubDomains" },
            { key: "Content-Security-Policy-Report-Only", value: contentSecurityPolicy() },
          ],
        },
        // The admin panel is stricter: same-origin only, enforced, never cached or indexed.
        {
          source: "/admin/:path*",
          headers: [
            { key: "Referrer-Policy", value: "no-referrer" },
            { key: "Permissions-Policy", value: "camera=(), microphone=(), geolocation=()" },
            { key: "Cross-Origin-Opener-Policy", value: "same-origin" },
            { key: "X-Robots-Tag", value: "noindex, nofollow" },
            { key: "Cache-Control", value: "no-store" },
            {
              // `next dev` needs eval for hot reload, so it only reports; builds enforce.
              key:
                process.env.NODE_ENV === "production"
                  ? "Content-Security-Policy"
                  : "Content-Security-Policy-Report-Only",
              value: adminContentSecurityPolicy,
            },
          ],
        },
      ];
    },
  }),
};

export default nextConfig;
