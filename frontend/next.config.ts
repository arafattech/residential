import type { NextConfig } from "next";

// Images uploaded in the Laravel admin are served from the API host; allow next/image to optimise them.
const api = new URL(process.env.API_URL ?? "http://localhost:8000/api/v1");

const nextConfig: NextConfig = {
  cacheComponents: true,
  partialPrefetching: true,
  images: {
    qualities: [75, 85, 90],
    remotePatterns: [
      {
        protocol: api.protocol.replace(":", "") as "http" | "https",
        hostname: api.hostname,
        port: api.port,
        pathname: "/storage/**",
      },
    ],
    // Local development only (or NEXT_IMAGE_ALLOW_LOCAL=1 for a local production test): the API runs on localhost, which Next treats as a private address.
    dangerouslyAllowLocalIP: process.env.NODE_ENV !== "production" || process.env.NEXT_IMAGE_ALLOW_LOCAL === "1",
  },
  async redirects() {
    return [{ source: "/about-us", destination: "/about-us/our-story", permanent: false },
      { source: "/contact", destination: "/contact/contact-us", permanent: false }];
  },
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
