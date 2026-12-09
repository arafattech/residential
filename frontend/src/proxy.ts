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
 * knows its slug is wrong the status (200) is already sent. Two lists come from Laravel and are kept in memory
 * like the redirects: the addresses that exist (/seo/paths) and the ones the menu switched off (/seo/off-paths).
 */
type Paths = { at: number; set: Set<string> | null; off: Set<string> };
const gp = globalThis as typeof globalThis & { __paths?: Paths };
const FIXED = new Set(["/", "/projects", "/projects/ongoing", "/projects/upcoming", "/projects/completed", "/news-events", "/career", "/about-us", "/contact"]);

async function list(path: string): Promise<Set<string> | null> {
  try {
    const res = await fetch(`${API}${path}`, { signal: AbortSignal.timeout(2000), cache: "no-store" });
    return res.ok ? new Set(((await res.json()) as string[]).map((p) => p.toLowerCase())) : null;
  } catch {
    return null;
  }
}

async function loadPaths(force = false): Promise<Paths> {
  const store = (gp.__paths ??= { at: 0, set: null, off: new Set() });
  store.off ??= new Set(); // a store kept in memory by an older copy of this file has no second list
  if (store.set && !force && Date.now() - store.at < TTL) return store;
  const [set, off] = await Promise.all([list("/seo/paths"), list("/seo/off-paths")]);
  if (set) {
    store.set = set;
    store.off = off ?? new Set(); // an older Laravel has no second list: nothing is switched off
    store.at = Date.now();
  } else {
    // keep the old lists; try again in a few seconds
    store.at = Date.now() - TTL + 5_000;
  }
  return store;
}

/** true = the address is a page; false = it is not (answer 404); null = cannot tell (API down, let it through). */
async function exists(key: string): Promise<boolean | null> {
  let paths = await loadPaths();
  if (paths.off.has(key)) return false; // switched off in the menu: 404 for the built-in pages below too
  if (FIXED.has(key)) return true;
  // multi-level pages like /about-us/our-story, detail pages, and any single-level address
  if (!paths.set) return null;
  if (paths.set.has(key)) return true;
  // a page that was published a moment ago: look again, at most every 5 seconds
  if (Date.now() - paths.at > 5_000) {
    paths = await loadPaths(true);
    if (paths.set?.has(key)) return true;
  }
  return paths.set ? false : null;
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
