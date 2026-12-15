import { cacheLife, cacheTag } from "next/cache";
import { API_URL } from "./api";
import type { Img } from "./projects";

export type Member = { id: number; name: string; title: string; image: Img | null; bio: string };

export type CmsBlock =
  | { id: string; type: "banner"; data: { title: string; image: Img | null } }
  | { id: string; type: "story"; data: { title?: string; text?: string; image?: Img | null } }
  | { id: string; type: "columns"; data: { title?: string; left?: string; right?: string } }
  | { id: string; type: "logo_rationale"; data: { text?: string; image?: Img | null } }
  | { id: string; type: "vision_mission"; data: { items: { title: string; text: string; image: Img | null }[] } }
  | { id: string; type: "values"; data: { title?: string; text?: string; image?: Img | null; items: { title: string; text: string }[] } }
  | { id: string; type: "intro"; data: { title?: string; text?: string } }
  | { id: string; type: "cards"; data: { columns?: number; items: { title: string; text: string; badge?: string; image: Img | null }[] } }
  | { id: string; type: "firsts"; data: { title?: string; slides: { headline: string; place: string; name: string; image: Img | null; left_image: Img | null; right_image: Img | null }[] } }
  | { id: string; type: "tiles"; data: { title?: string; columns?: number; items: { title: string; text: string; image: Img | null; links: { label: string; url: string }[] }[] } }
  | { id: string; type: "logos"; data: { title?: string; text?: string; images: Img[] } }
  | { id: string; type: "statement"; data: { text?: string; cta_label?: string; cta_url?: string } }
  | { id: string; type: "testimonials"; data: { items: { name: string; quote: string; image: Img | null }[] } }
  | { id: string; type: "grid_text"; data: { text?: string; images: Img[] } }
  | { id: string; type: "text_image"; data: { text?: string; image?: Img | null; image_right?: boolean } }
  | { id: string; type: "text_float"; data: { text?: string; image?: Img | null; floating_image?: Img | null } }
  | { id: string; type: "richtext"; data: { text?: string } }
  | { id: string; type: "heading"; data: { text?: string } }
  | { id: string; type: "team"; data: { title: string; group: string; dimmed?: boolean; featured: Member | null; members: Member[] } }
  | { id: string; type: "contact_hero"; data: { title: string; image?: Img | null; links: { title: string; brief: string; url: string }[] } }
  | { id: string; type: "form"; data: { title: string; form: string; show_details?: boolean } }
  | { id: string; type: "map"; data: { title: string; lat: number; lng: number } }
  | { id: string; type: "full_image"; data: { title?: string; image?: Img | null } };

export type CmsPageFull = {
  slug: string;
  path: string;
  type: string;
  title: string;
  parent: string | null;
  blocks: CmsBlock[];
  seo: { title: string; description: string | null; image: Img | null };
  updated_at: string;
};

async function fetchPage(path: string): Promise<CmsPageFull | null> {
  "use cache";
  cacheLife({ stale: 300, revalidate: 60, expire: 3600 });
  cacheTag("pages");
  const res = await fetch(`${API_URL}/pages/${path.split("/").map(encodeURIComponent).join("/")}`);
  if (res.status === 404) return null;
  if (!res.ok) throw new Error(`Page API returned HTTP ${res.status}`);
  return (await res.json()) as CmsPageFull;
}

/** A page made of blocks; null if it does not exist or still has unsupported (not yet converted) content. */
export async function getPage(path: string): Promise<CmsPageFull | null> {
  const page = await fetchPage(path);
  if (!page || page.blocks.length === 0) return null;
  return page;
}

async function fetchPaths(): Promise<{ path: string; updated_at: string }[]> {
  "use cache";
  cacheLife({ stale: 300, revalidate: 60, expire: 3600 });
  cacheTag("pages");
  const res = await fetch(`${API_URL}/pages-paths`);
  return res.ok ? ((await res.json()) as { path: string; updated_at: string }[]) : [];
}

export const getPagePaths = () => fetchPaths().catch(() => []);
