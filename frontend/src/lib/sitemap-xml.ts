import type { SitemapData, SitemapUrl } from "@/lib/seo";
import { SITE_URL } from "@/lib/seo";

export const SITEMAP_NAMES = ["pages", "projects", "news", "jobs", "locations"] as const;
export type SitemapName = (typeof SITEMAP_NAMES)[number];

const esc = (s: string) => s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");

/** Fixed list pages that exist as routes but are not stored as CMS pages. */
const EXTRA_PAGES = ["/projects/ongoing", "/projects/upcoming", "/projects/completed"];

export function urlsFor(name: SitemapName, data: SitemapData): SitemapUrl[] {
  if (name !== "pages") return data[name];
  const seen = new Set<string>();
  const list = [data.home, ...data.pages, ...EXTRA_PAGES.map((path) => ({ path, lastmod: data.home.lastmod }))];
  return list.filter((u) => (seen.has(u.path) ? false : (seen.add(u.path), true)));
}

export function urlsetXml(urls: SitemapUrl[]): string {
  const rows = urls.map((u) => {
    const loc = SITE_URL + (u.path === "/" ? "" : u.path);
    const img = u.image ? `<image:image><image:loc>${esc(u.image)}</image:loc>${u.title ? `<image:title>${esc(u.title)}</image:title>` : ""}</image:image>` : "";
    return `  <url><loc>${esc(loc)}</loc>${u.lastmod ? `<lastmod>${u.lastmod}</lastmod>` : ""}${img}</url>`;
  });
  return `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">\n${rows.join("\n")}\n</urlset>\n`;
}
