import type { Metadata } from "next";
import { cacheLife, cacheTag } from "next/cache";
import { API_URL, getLayout } from "@/lib/api";

export const SITE_URL = (process.env.NEXT_PUBLIC_SITE_URL ?? "http://localhost:3000").replace(/\/$/, "");

export type SeoImage = { url: string; width?: number | null; height?: number | null; alt?: string } | null | undefined;

/** One line, at most ~160 characters (search results cut longer ones), cut at a word boundary. */
function shortDescription(text: string | null | undefined): string | undefined {
  const s = (text ?? "").replace(/\s+/g, " ").trim();
  if (!s) return undefined;
  if (s.length <= 160) return s;
  const cut = s.slice(0, 157);
  return cut.slice(0, Math.max(cut.lastIndexOf(" "), 100)).replace(/[\s,;:.\-–]+$/, "") + "…";
}

/**
 * Metadata for one page: title, description, canonical, Open Graph and Twitter card in one place.
 * An image falls back to the default share image from Site settings.
 */
export async function pageMeta(o: {
  title?: string | null;
  description?: string | null;
  path: string;
  image?: SeoImage;
  type?: "website" | "article";
  publishedTime?: string | null;
  noindex?: boolean;
}): Promise<Metadata> {
  const { site } = await getLayout();
  const image = o.image ?? (site.og_default_image ? { url: site.og_default_image } : null);
  const title = o.title || site.site_title || site.site_name;
  // "{site}" in a description stands for the site name from Site settings
  const description = shortDescription((o.description || site.meta_description)?.replaceAll("{site}", site.site_name));
  return {
    // a title that already names the site is not given the ending again
    title: o.title ? (o.title.toLowerCase().includes(site.site_name.toLowerCase()) ? { absolute: o.title } : o.title) : undefined,
    description,
    alternates: { canonical: o.path },
    robots: o.noindex ? { index: false, follow: false } : undefined,
    openGraph: {
      type: o.type ?? "website",
      title,
      description,
      url: o.path,
      siteName: site.site_name,
      publishedTime: o.publishedTime ?? undefined,
      images: image ? [{ url: image.url, width: image.width ?? undefined, height: image.height ?? undefined, alt: image.alt || undefined }] : undefined,
    },
    twitter: { card: image ? "summary_large_image" : "summary", title, description, site: site.twitter_handle || undefined, images: image ? [image.url] : undefined },
  };
}

/** A BreadcrumbList for schema.org. `path` is the page address ("/projects/x"). */
export function breadcrumbLd(items: { name: string; path: string }[]) {
  return {
    "@type": "BreadcrumbList",
    itemListElement: [{ name: "Home", path: "/" }, ...items].map((it, i) => ({
      "@type": "ListItem",
      position: i + 1,
      name: it.name,
      item: SITE_URL + (it.path === "/" ? "" : it.path),
    })),
  };
}

/* ---------- sitemap, robots, redirects (from the Laravel API) ---------- */

export type SitemapUrl = { path: string; lastmod?: string | null; image?: string | null; title?: string };
export type SitemapData = { home: SitemapUrl; pages: SitemapUrl[]; projects: SitemapUrl[]; news: SitemapUrl[]; jobs: SitemapUrl[]; locations: SitemapUrl[] };

export async function getSitemapData(): Promise<SitemapData | null> {
  "use cache";
  cacheLife({ stale: 300, revalidate: 300, expire: 3600 });
  cacheTag("pages", "projects", "news", "jobs");
  try {
    const res = await fetch(`${API_URL}/seo/sitemap`);
    return res.ok ? ((await res.json()) as SitemapData) : null;
  } catch {
    return null;
  }
}

export async function getRobotsText(): Promise<string> {
  "use cache";
  cacheLife({ stale: 300, revalidate: 300, expire: 3600 });
  cacheTag("layout");
  try {
    const res = await fetch(`${API_URL}/seo/robots`);
    if (res.ok) return ((await res.json()) as { text: string }).text;
  } catch {}
  return "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /api/\n";
}
