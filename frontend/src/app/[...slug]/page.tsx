import type { Metadata } from "next";
import { Suspense } from "react";
import { CmsPage } from "@/components/cms/CmsPage";
import { getPage, getPagePaths } from "@/lib/cms";

/**
 * Every page that is built from admin blocks (About Shanta pages, Privacy ...), found by its path.
 * Pages whose content is not converted yet (built in later phases) still show a "coming soon" stand-in (noindex).
 */
export async function generateStaticParams() {
  const paths = await getPagePaths();
  // a catch-all needs at least one entry to prerender; the stand-in covers the rest at request time
  return paths.length ? paths.map((p) => ({ slug: p.path.split("/") })) : [{ slug: ["about-us", "our-story"] }];
}

export async function generateMetadata({ params }: PageProps<"/[...slug]">): Promise<Metadata> {
  const { slug } = await params;
  const page = await getPage(slug.join("/"));
  if (!page) return { title: "Coming soon", robots: { index: false, follow: false } };
  const { seo } = page;
  return {
    title: seo.title,
    description: seo.description ?? undefined,
    alternates: { canonical: `/${page.path}` },
    openGraph: {
      title: seo.title,
      description: seo.description ?? undefined,
      url: `/${page.path}`,
      images: seo.image ? [{ url: seo.image.url, width: seo.image.width ?? undefined, height: seo.image.height ?? undefined }] : undefined,
    },
  };
}

async function Content({ params }: { params: Promise<{ slug: string[] }> }) {
  const { slug } = await params;
  const page = await getPage(slug.join("/"));
  if (page) return <CmsPage blocks={page.blocks} />;
  const title = slug[slug.length - 1].replace(/-/g, " ");
  return (
    <section className="flex min-h-[70vh] flex-col items-center justify-center gap-4 px-[var(--gutter)] pt-[var(--header-h)] text-center">
      <h1 className="m-0 text-4xl font-medium uppercase tracking-wide md:text-6xl">{title}</h1>
      <p className="m-0 opacity-60">This page is built in a later phase.</p>
    </section>
  );
}

export default function Page({ params }: PageProps<"/[...slug]">) {
  return (
    <Suspense fallback={null}>
      <Content params={params} />
    </Suspense>
  );
}
