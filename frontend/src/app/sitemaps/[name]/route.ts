import { getSitemapData } from "@/lib/seo";
import { SITEMAP_NAMES, urlsFor, urlsetXml, type SitemapName } from "@/lib/sitemap-xml";

/** /sitemaps/pages.xml, projects.xml, news.xml, jobs.xml, locations.xml */
export async function GET(_req: Request, ctx: RouteContext<"/sitemaps/[name]">) {
  const { name: file } = await ctx.params;
  const name = file.replace(/\.xml$/, "") as SitemapName;
  if (!file.endsWith(".xml") || !SITEMAP_NAMES.includes(name)) return new Response("Not found", { status: 404 });
  const data = await getSitemapData();
  if (!data) return new Response("Sitemap unavailable", { status: 503, headers: { "Retry-After": "60" } });
  return new Response(urlsetXml(urlsFor(name, data)), { headers: { "Content-Type": "application/xml; charset=utf-8", "Cache-Control": "public, max-age=0, s-maxage=300" } });
}
