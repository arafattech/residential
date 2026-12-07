import type { Metadata } from "next";
import { Suspense } from "react";

/**
 * TEMPORARY (Phase 3 only): the menu links to pages that are built in later phases.
 * This stand-in keeps those links from showing a 404 while the frame is reviewed.
 * It is removed as each real page route is added.
 */
export const metadata: Metadata = { title: "Coming soon", robots: { index: false, follow: false } };

async function Placeholder({ params }: { params: Promise<{ slug: string[] }> }) {
  const { slug } = await params;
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
      <Placeholder params={params} />
    </Suspense>
  );
}
