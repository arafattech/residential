import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { JsonLd } from "@/components/seo/JsonLd";
import { NewsGallery } from "@/components/news/NewsGallery";
import { NextNews } from "@/components/news/NextNews";
import { ShareBar } from "@/components/news/ShareBar";
import { ImageGate } from "@/components/ImageGate";
import { Pic } from "@/components/Pic";
import { dateParts, getNewsPost, getNewsSlugs, getNextNews } from "@/lib/news";
import { breadcrumbLd, pageMeta, SITE_URL } from "@/lib/seo";

export async function generateStaticParams() {
  const slugs = (await getNewsSlugs()) ?? [];
  // a dynamic route needs at least one entry to prerender (empty on a fresh database); the page itself checks the post exists
  return slugs.length ? slugs.slice(0, 30).map((s) => ({ slug: s.slug })) : [{ slug: "none" }];
}

export async function generateMetadata({ params }: PageProps<"/news-events/[slug]">): Promise<Metadata> {
  const { slug } = await params;
  const post = await getNewsPost(slug);
  if (!post) return { title: "Not found", robots: { index: false } };
  const { seo } = post;
  const image = seo.image ?? post.image;
  return pageMeta({ title: seo.title, description: seo.description, path: `/news-events/${post.slug}`, image, type: "article", publishedTime: post.date });
}

async function Content({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const post = await getNewsPost(slug);
  if (!post) notFound();
  const d = dateParts(post.date);
  const url = `${SITE_URL}/news-events/${post.slug}`;
  const ld = [
    breadcrumbLd([
      { name: "News & Events", path: "/news-events" },
      { name: post.title, path: `/news-events/${post.slug}` },
    ]),
    {
    "@type": "NewsArticle",
    headline: post.title.slice(0, 110),
    datePublished: post.date ?? undefined,
    dateModified: post.updated_at,
    image: post.image ? [post.image.url] : undefined,
    mainEntityOfPage: url,
    publisher: { "@id": `${SITE_URL}/#organization` },
    },
  ];
  const next = await getNextNews(post.slug);
  const bn = /[ঀ-৿]/.test(post.title);

  return (
    <article className="nd">
      <JsonLd data={ld} />
      <div className="nd-col">
        <Link href="/news-events" className="nd-back">
          <svg width="8" height="15" viewBox="0 0 8 15" fill="none" stroke="currentColor" aria-hidden><path d="M7 1 1 7.5 7 14" /></svg> Back
        </Link>
        <p className="nd-label">News &amp; Event</p>
        <h1 lang={bn ? "bn" : undefined}>{post.title}</h1>
        {d.full && <time dateTime={post.date ?? undefined} className="nd-date">{d.full}</time>}
        {post.image && (
          <div className="nd-cover">
            <ImageGate />
            <div className="nd-cover-box"><Pic img={post.image} alt={post.title} cover priority sizes="(min-width:1024px) 70vw, 100vw" /></div>
          </div>
        )}
        <div className="nd-body rt" dangerouslySetInnerHTML={{ __html: post.body }} />
        {post.gallery.length > 0 && <NewsGallery images={post.gallery} />}
      </div>
      <ShareBar url={url} title={post.title} />
      <NextNews posts={next} />
    </article>
  );
}

export default function NewsDetailPage({ params }: PageProps<"/news-events/[slug]">) {
  return (
    <Suspense fallback={<div className="page-fallback" aria-busy />}>
      <Content params={params} />
    </Suspense>
  );
}
