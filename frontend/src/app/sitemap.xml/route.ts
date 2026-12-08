import { getSitemapData, SITE_URL } from "@/lib/seo";
import { SITEMAP_NAMES } from "@/lib/sitemap-xml";

/** /sitemap.xml: the index that points to one sitemap per content type. */
export async function GET() {
  const data = await getSitemapData();
  const names = data ? SITEMAP_NAMES.filter((n) => (n === "pages" ? true : (data[n]?.length ?? 0) > 0)) : [];
  const body = `<?xml version="1.0" encoding="UTF-8"?>\n<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n${names
    .map((n) => `  <sitemap><loc>${SITE_URL}/sitemaps/${n}.xml</loc></sitemap>`)
    .join("\n")}\n</sitemapindex>\n`;
  return new Response(body, { headers: { "Content-Type": "application/xml; charset=utf-8", "Cache-Control": "public, max-age=0, s-maxage=300" } });
}
