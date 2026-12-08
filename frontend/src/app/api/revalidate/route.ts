import { revalidateTag } from "next/cache";
import { timingSafeEqual } from "node:crypto";

/**
 * Called by Laravel right after something is saved in the admin, so the website shows it immediately.
 * POST /api/revalidate   header: x-revalidate-secret   body: { "tags": ["layout"] }
 */
const ALLOWED_TAGS = /^[a-z0-9:_-]{1,100}$/i;

function secretMatches(given: string | null): boolean {
  const expected = process.env.REVALIDATE_SECRET;
  if (!expected || !given) return false;
  const a = Buffer.from(given);
  const b = Buffer.from(expected);
  return a.length === b.length && timingSafeEqual(a, b);
}

export async function POST(request: Request) {
  if (!secretMatches(request.headers.get("x-revalidate-secret"))) {
    return Response.json({ error: "forbidden" }, { status: 403 });
  }
  const body = (await request.json().catch(() => ({}))) as { tags?: unknown };
  const tags = Array.isArray(body.tags) ? body.tags.filter((t): t is string => typeof t === "string" && ALLOWED_TAGS.test(t)) : [];
  for (const tag of tags) revalidateTag(tag, { expire: 0 });
  // the redirect list also lives in memory inside proxy.ts
  if (tags.includes("redirects")) (globalThis as { __redirects?: unknown }).__redirects = undefined;
  // the list of existing addresses (real 404s) changes when content is published or removed
  if (tags.some((t) => ["pages", "projects", "news", "jobs"].includes(t))) (globalThis as { __paths?: unknown }).__paths = undefined;
  return Response.json({ revalidated: tags });
}
