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

export { dateParts } from "./dates";
