import type { NextConfig } from "next";

// Images uploaded in the Laravel admin are served from the API host; allow next/image to optimise them.
const api = new URL(process.env.API_URL ?? "http://localhost:8000/api/v1");

// Laravel builds the image links from its APP_URL, which can be the other twin of the API host
// (https://site.com while API_URL is https://www.site.com, or the other way round). next/image matches hosts exactly,
// so allow both twins of a real domain name. localhost and IP addresses have no twin.
const imageHosts = (() => {
  const hosts = [api.hostname];
  try {
    if (process.env.NEXT_PUBLIC_SITE_URL) hosts.push(new URL(process.env.NEXT_PUBLIC_SITE_URL).hostname);
  } catch {
    /* an unreadable NEXT_PUBLIC_SITE_URL only means one host less */
  }
  return [...new Set(hosts.flatMap((h) => (!h.includes(".") || /^[\d.]+$/.test(h) || h.includes(":") ? [h] : [h, h.startsWith("www.") ? h.slice(4) : `www.${h}`])))];
})();

const nextConfig: NextConfig = {
  cacheComponents: true,
  partialPrefetching: true,
  images: {
    qualities: [75, 85, 90],
    remotePatterns: imageHosts.map((hostname) => ({
      protocol: api.protocol.replace(":", "") as "http" | "https",
      hostname,
      port: api.port,
      pathname: "/storage/**",
    })),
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
