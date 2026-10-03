import type { NextConfig } from "next";

// Static export is only for the FTP deploy (set STATIC_EXPORT=1 in CI).
// It can't coexist with the API routes, so local dev stays a normal server.
const isExport = process.env.STATIC_EXPORT === "1";

const nextConfig: NextConfig = {
  ...(isExport && { output: "export", trailingSlash: true }),
  images: {
    // The default image optimizer needs a server.
    unoptimized: isExport,
    formats: ["image/avif", "image/webp"],
    remotePatterns: [{ protocol: "https", hostname: "images.unsplash.com" }],
  },
};

export default nextConfig;
