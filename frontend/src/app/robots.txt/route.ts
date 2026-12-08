import { getRobotsText, SITE_URL } from "@/lib/seo";

/** /robots.txt: text is editable in admin (Site settings > Analytics & SEO); the Sitemap line is always added. */
export async function GET() {
  const text = (await getRobotsText()).replace(/^\s*Sitemap:.*$/gim, "").trim();
  return new Response(`${text}\n\nSitemap: ${SITE_URL}/sitemap.xml\n`, { headers: { "Content-Type": "text/plain; charset=utf-8", "Cache-Control": "public, max-age=0, s-maxage=300" } });
}
