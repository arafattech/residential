import { NextResponse, type NextRequest } from "next/server";

/**
 * Redirect manager: Admin > Redirects. The list is fetched from Laravel and kept in memory for 60 seconds
 * (and cleared at once when Laravel saves a redirect, see /api/revalidate). One in-memory lookup per request.
 */
type Rule = { from: string; to: string; status: number };
type Store = { at: number; map: Map<string, Rule> | null };

const g = globalThis as typeof globalThis & { __redirects?: Store };
const API = process.env.API_URL ?? "http://localhost:8000/api/v1";
const TTL = 60_000;

async function rules(): Promise<Map<string, Rule>> {
  const store = (g.__redirects ??= { at: 0, map: null });
  if (store.map && Date.now() - store.at < TTL) return store.map;
  try {
    const res = await fetch(`${API}/redirects`, { signal: AbortSignal.timeout(2000), cache: "no-store" });
    if (res.ok) {
      const list = (await res.json()) as Rule[];
      store.map = new Map(list.map((r) => [r.from.toLowerCase(), r]));
      store.at = Date.now();
    }
  } catch {
    // keep the old list; try again in a few seconds
    store.at = Date.now() - TTL + 5_000;
  }
  return store.map ?? new Map();
}

/**
 * Real 404 status for addresses that do not exist. The pages themselves stream, so by the time a page
 * knows its slug is wrong the status (200) is already sent. The list of existing addresses comes from
 * Laravel (/seo/paths) and is kept in memory like the redirects.
 */
type Paths = { at: number; set: Set<string> | null };
const gp = globalThis as typeof globalThis & { __paths?: Paths };
const FIXED = new Set(["/", "/projects", "/projects/ongoing", "/projects/upcoming", "/projects/completed", "/news-events", "/career", "/about-us", "/contact"]);

async function loadPaths(force = false): Promise<Set<string> | null> {
  const store = (gp.__paths ??= { at: 0, set: null });
  if (store.set && !force && Date.now() - store.at < TTL) return store.set;
  try {
    const res = await fetch(`${API}/seo/paths`, { signal: AbortSignal.timeout(2000), cache: "no-store" });
    if (res.ok) {
      store.set = new Set(((await res.json()) as string[]).map((p) => p.toLowerCase()));
      store.at = Date.now();
    }
  } catch {
    store.at = Date.now() - TTL + 5_000;
  }
  return store.set;
}

/** true = the address is a page; false = it is not (answer 404); null = cannot tell (API down, let it through). */
async function exists(key: string): Promise<boolean | null> {
  if (FIXED.has(key)) return true;
  // multi-level pages like /about-us/our-story, detail pages, and any single-level address
  let set = await loadPaths();
  if (!set) return null;
  if (set.has(key)) return true;
  // a page that was published a moment ago: look again, at most every 5 seconds
  const store = gp.__paths!;
  if (Date.now() - store.at > 5_000) {
    set = await loadPaths(true);
    if (set?.has(key)) return true;
  }
  return set ? false : null;
}

export async function proxy(request: NextRequest) {
  const { pathname } = request.nextUrl;
  const key = (pathname.length > 1 ? pathname.replace(/\/+$/, "") : pathname).toLowerCase();
  const rule = (await rules()).get(key);
  if (!rule) {
    if ((await exists(key)) === false) return NextResponse.rewrite(new URL("/_not-found", request.url), { status: 404 });
    return NextResponse.next();
  }
  const target = /^https?:\/\//i.test(rule.to) ? new URL(rule.to) : new URL(rule.to, request.url);
  if (target.origin === request.nextUrl.origin && target.pathname === pathname) return NextResponse.next(); // never loop
  return NextResponse.redirect(target, rule.status === 302 ? 307 : 301);
}

export const config = {
  matcher: ["/((?!api/|_next/|img/|fonts/|favicon.ico|sitemap|sitemaps/|robots.txt|.*\\.[a-zA-Z0-9]{2,5}$).*)"],
};
