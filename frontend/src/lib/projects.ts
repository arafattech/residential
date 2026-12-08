import { cacheLife, cacheTag } from "next/cache";
import { API_URL } from "./api";

export type Img = { url: string; alt: string; width: number | null; height: number | null };
export type Named = { slug: string; name: string };

export type ProjectCardData = {
  slug: string;
  name: string;
  address: string;
  type: string;
  sold_out: boolean;
  status: Named | null;
  location: Named | null;
  image: Img | null;
};

export type ProjectList = {
  data: ProjectCardData[];
  meta: { total: number; page: number; last_page: number; per_page: number };
};

export type ProjectFilters = {
  statuses: Named[];
  locations: Named[];
  types: Named[];
};

export type Pair = { title: string; subtitle: string };

export type Section =
  | { id: string; type: "banner"; data: { title?: string; subtitle?: string; brief?: string; image?: Img; small_image?: Img; floating_image?: Img; small_image_text?: string; floating_image_text?: string } }
  | { id: string; type: "overview"; data: { title?: string; text?: string; image?: Img; stats?: Pair[]; facts?: Pair[] } }
  | { id: string; type: "text_block"; data: { text?: string } }
  | { id: string; type: "amenities"; data: { title?: string; subtitle?: string; image?: Img; slider?: Img[]; items?: { icon?: string; text: string; svg?: string | null }[] } }
  | { id: string; type: "gallery"; data: { title?: string; images?: Img[] } }
  | { id: string; type: "video"; data: { items?: { url: string; thumbnail?: Img }[]; button_label?: string; button_url?: string } }
  | { id: string; type: "vr"; data: { title?: string; image?: Img; button_label?: string; button_url?: string } }
  | { id: string; type: "location"; data: { title?: string; subtitle?: string; name?: string; image?: Img; button_label?: string; button_url?: string } }
  | { id: string; type: "contact_form"; data: { title?: string; subtitle?: string } };

export type ProjectDetail = {
  id: number;
  slug: string;
  name: string;
  layout: "platinum" | "residential" | "commercial" | string;
  type: string;
  status: Named | null;
  location: Named | null;
  address: string;
  lat: number | null;
  lng: number | null;
  microsite_url: string | null;
  sold_out: boolean;
  description: string | null;
  thumbnail: Img | null;
  seo: { title: string; description: string | null; image: Img | null };
  sections: Section[];
  related: ProjectCardData[];
  updated_at: string;
};

export type CmsPage = {
  slug: string;
  title: string;
  data: Record<string, unknown>;
  seo: { title: string; description: string | null; image: Img | null };
};

export type HomeBlock =
  | { id: string; type: "hero"; data: { title?: string; slides: { image: Img }[] } }
  | { id: string; type: "intro"; data: { text?: string; image?: Img | null; marquee?: string[]; video_url?: string | null; vimeo_id?: string | null } }
  | { id: string; type: "featured_projects"; data: { title?: string; items: { slug: string; name: string; address: string; type: string; status: string | null; image: Img | null; mobile_image: Img | null; video_url: string | null; video_poster: Img | null }[] } }
  | { id: string; type: "stats"; data: { heading?: string; image?: Img | null; items: { label: string; value: number; prefix?: string; suffix?: string }[] } }
  | { id: string; type: "projects_map"; data: { title?: string } }
  | { id: string; type: "explore"; data: { title?: string; items: { title: string; url?: string; image?: Img | null; video_url?: string | null; vimeo_id?: string | null }[] } }
  | { id: string; type: "businesses"; data: { title?: string; items: { name: string; image?: Img | null; companies: { label: string; url: string }[] }[] } }
  | { id: string; type: "connect"; data: { title?: string; image?: Img | null; links: { title: string; brief?: string; url?: string }[] } };

export type HomeData = { title: string; seo: { title: string | null; description: string | null; image: Img | null }; blocks: HomeBlock[]; updated_at: string };

export type ListQuery = { status?: string; location?: string; type?: string; q?: string; page?: number };

export const PAGE_SIZE = 20;

/** Cached for a minute; Laravel clears the "projects" tag the moment a project is saved in the admin. */
export async function cached<T>(path: string, tag = "projects", tag2?: string): Promise<T | null> {
  "use cache";
  cacheLife({ stale: 300, revalidate: 60, expire: 3600 });
  cacheTag(tag);
  if (tag2) cacheTag(tag2);

  const res = await fetch(`${API_URL}${path}`);
  if (res.status === 404) return null;
  if (!res.ok) throw new Error(`API ${path} returned HTTP ${res.status}`);
  return (await res.json()) as T;
}

export async function getProjects(query: ListQuery): Promise<ProjectList> {
  const params = new URLSearchParams();
  if (query.status && query.status !== "all") params.set("status", query.status);
  if (query.location) params.set("location", query.location);
  if (query.type) params.set("type", query.type);
  if (query.q) params.set("q", query.q);
  // "Load more" renders the first PAGE_SIZE * page projects so every state is a plain, crawlable URL.
  params.set("per_page", String(PAGE_SIZE * Math.max(1, query.page ?? 1)));
  const list = await cached<ProjectList>(`/projects?${params}`);
  return list ?? { data: [], meta: { total: 0, page: 1, last_page: 1, per_page: PAGE_SIZE } };
}

export type Pin = { slug: string; name: string; address: string; type: string; status: string | null; location: string | null; lat: number; lng: number; image: Img | null };
export const getProjectPins = () => cached<Pin[]>("/projects-pins");
export const getProjectFilters = () => cached<ProjectFilters>("/projects/filters");
export const getProject = (slug: string) => cached<ProjectDetail>(`/projects/${encodeURIComponent(slug)}`);
export const getProjectSlugs = () => cached<{ slug: string; updated_at: string }[]>("/projects-slugs");
/** Home page: depends on both the page blocks and the featured projects. */
export const getHome = () => cached<HomeData>("/home", "pages", "projects");
export const getCmsPage = (slug: string) => cached<CmsPage>(`/pages/${encodeURIComponent(slug)}`, "pages");
