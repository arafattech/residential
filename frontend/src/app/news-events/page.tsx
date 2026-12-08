import type { Metadata } from "next";
import Link from "next/link";
import { Suspense } from "react";
import { NewsFeed } from "@/components/news/NewsFeed";
import { getNews } from "@/lib/news";
import { getCmsPage } from "@/lib/projects";
import { pageMeta } from "@/lib/seo";

export async function generateMetadata(): Promise<Metadata> {
  const page = await getCmsPage("news-events");
  return pageMeta({ title: page?.seo.title || "News & Events", description: page?.seo.description || "News, press coverage and events from Shanta Holdings.", path: "/news-events", image: page?.seo.image });
}

const TABS = [
  { key: "", label: "All" },
  { key: "news", label: "News" },
  { key: "event", label: "Event" },
] as const;

async function Header() {
  const page = await getCmsPage("news-events");
  const subtitle = (page?.data.subtitle as string | undefined) ?? "Stay updated with us";
  return (
    <div className="nl-head">
      <h1>{page?.title ? page.title.replace(/ and /i, " & ") : "News & Events"}</h1>
      <p>{subtitle}</p>
    </div>
  );
}

/** Tabs and cards depend on ?type=, so they render per request. Tabs are plain links (work without JavaScript). */
async function Results({ searchParams }: { searchParams: PageProps<"/news-events">["searchParams"] }) {
  const sp = await searchParams;
  const raw = Array.isArray(sp.type) ? sp.type[0] : sp.type;
  const kind = raw === "news" || raw === "event" ? raw : "";
  const list = await getNews(kind, 1);
  return (
    <>
      <nav className="nl-tabs" aria-label="Filter">
        {TABS.map((t) => (
          <Link key={t.key} href={t.key ? `/news-events?type=${t.key}` : "/news-events"} aria-current={kind === t.key ? "page" : undefined} scroll={false}>
            {t.label}
          </Link>
        ))}
      </nav>
      <NewsFeed key={kind} kind={kind} first={list.data} lastPage={list.meta.last_page} />
    </>
  );
}

export default function NewsPage({ searchParams }: PageProps<"/news-events">) {
  return (
    <div className="nl">
      <Suspense fallback={<div className="page-fallback" aria-busy />}>
        <Header />
      </Suspense>
      <Suspense fallback={<div className="nl-skeleton" />}>
        <Results searchParams={searchParams} />
      </Suspense>
    </div>
  );
}
