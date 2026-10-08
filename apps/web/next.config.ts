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
  ...(isExport && { output: "export", trailingSlash: true }),
  poweredByHeader: false,
  images: {
    // The default image optimizer needs a server.
    unoptimized: isExport,
    qualities: [75, 92],
    formats: ["image/avif", "image/webp"],
    remotePatterns: [{ protocol: "https", hostname: "images.unsplash.com" }, ...mediaPatterns()],
  },
  // Same-origin admin panel: the admin app (basePath /admin) runs separately and is proxied here.
  ...(!isExport && {
    async rewrites() {
      const admin = (process.env.ADMIN_ORIGIN ?? "http://localhost:3001").replace(/\/+$/, "");
      return [
        { source: "/admin", destination: `${admin}/admin` },
        { source: "/admin/:path*", destination: `${admin}/admin/:path*` },
      ];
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
      ];
    },
  }),
};

export default nextConfig;
