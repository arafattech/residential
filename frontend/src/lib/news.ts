import { cached, type Img } from "./projects";

export type NewsKind = "news" | "event" | "blog";
export type NewsCard = { slug: string; title: string; kind: NewsKind; date: string | null; image: Img | null };
export type NewsList = { data: NewsCard[]; meta: { page: number; last_page: number; total: number } };
export type NewsPost = NewsCard & {
  body: string;
  gallery: Img[];
  seo: { title: string; description: string | null; image: Img | null };
  updated_at: string;
};

export const NEWS_PAGE_SIZE = 12;

export async function getNews(kind: "news" | "event" | "", page = 1): Promise<NewsList> {
  const q = new URLSearchParams({ per_page: String(NEWS_PAGE_SIZE), page: String(page) });
  if (kind) q.set("kind", kind);
  const list = await cached<NewsList>(`/news?${q}`, "news");
  return list ?? { data: [], meta: { page: 1, last_page: 1, total: 0 } };
}

export const getNewsPost = (slug: string) => cached<NewsPost>(`/news/${encodeURIComponent(slug)}`, "news");
export const getNewsSlugs = () => cached<{ slug: string; updated_at: string }[]>("/news-slugs", "news");

/** Posts for the "next news" slider: the ones just newer than this post first, then the older ones. */
export async function getNextNews(slug: string, max = 8): Promise<NewsCard[]> {
  const all = (await getNews("", 1)).data;
  const at = all.findIndex((p) => p.slug === slug);
  const others = all.filter((p) => p.slug !== slug);
  if (at < 0) return others.slice(0, max);
  const newer = all.slice(0, at).reverse();
  const older = all.slice(at + 1);
  return [...newer, ...older].slice(0, max);
}

export { dateParts } from "./dates";
