import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { ProjectPage } from "@/components/projects/ProjectPage";
import { getProject, getProjectSlugs } from "@/lib/projects";

const SITE_URL = (process.env.NEXT_PUBLIC_SITE_URL ?? "http://localhost:3000").replace(/\/$/, "");

export async function generateStaticParams() {
  const slugs = await getProjectSlugs().catch(() => null);
  return (slugs ?? []).map((s) => ({ slug: s.slug }));
}

export async function generateMetadata({ params }: PageProps<"/projects/[slug]">): Promise<Metadata> {
  const { slug } = await params;
  const project = await getProject(slug);
  if (!project) return { title: "Project not found", robots: { index: false, follow: false } };
  const { seo } = project;
  return {
    title: seo.title || project.name,
    description: seo.description ?? undefined,
    alternates: { canonical: `/projects/${project.slug}` },
    openGraph: {
      title: seo.title || project.name,
      description: seo.description ?? undefined,
      url: `/projects/${project.slug}`,
      type: "website",
      images: seo.image ? [{ url: seo.image.url, width: seo.image.width ?? undefined, height: seo.image.height ?? undefined, alt: seo.image.alt }] : undefined,
    },
    twitter: { card: "summary_large_image" },
  };
}

async function Project({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const project = await getProject(slug);
  if (!project) notFound();
  const url = `${SITE_URL}/projects/${project.slug}`;
  const jsonLd = {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "BreadcrumbList",
        itemListElement: [
          { "@type": "ListItem", position: 1, name: "Home", item: SITE_URL },
          { "@type": "ListItem", position: 2, name: "Projects", item: `${SITE_URL}/projects` },
          { "@type": "ListItem", position: 3, name: project.name, item: url },
        ],
      },
      {
        "@type": "Residence",
        name: project.name,
        url,
        description: project.seo.description ?? undefined,
        image: project.thumbnail?.url,
        address: { "@type": "PostalAddress", streetAddress: project.address, addressLocality: project.location?.name, addressCountry: "BD" },
      },
    ],
  };
  return (
    <>
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd).replace(/</g, "\\u003c") }} />
      <ProjectPage project={project} pageUrl={url} />
    </>
  );
}

export default function Page({ params }: PageProps<"/projects/[slug]">) {
  return (
    <Suspense fallback={<div className="pd-loading" aria-busy />}>
      <Project params={params} />
    </Suspense>
  );
}
