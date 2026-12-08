import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { JsonLd } from "@/components/seo/JsonLd";
import { ProjectPage } from "@/components/projects/ProjectPage";
import { getProject, getProjectSlugs } from "@/lib/projects";
import { breadcrumbLd, pageMeta, SITE_URL } from "@/lib/seo";

export async function generateStaticParams() {
  const slugs = await getProjectSlugs().catch(() => null);
  // a dynamic route needs at least one entry to prerender (empty on a fresh database); the page itself checks the project exists
  return slugs?.length ? slugs.map((s) => ({ slug: s.slug })) : [{ slug: "none" }];
}

export async function generateMetadata({ params }: PageProps<"/projects/[slug]">): Promise<Metadata> {
  const { slug } = await params;
  const project = await getProject(slug);
  if (!project) return { title: "Project not found", robots: { index: false, follow: false } };
  const { seo } = project;
  return pageMeta({ title: seo.title || project.name, description: seo.description, path: `/projects/${project.slug}`, image: seo.image ?? project.thumbnail });
}

/** Real 404 status for wrong addresses comes from src/proxy.ts; notFound() here is the safety net. */
async function Content({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const project = await getProject(slug);
  if (!project) notFound();
  const url = `${SITE_URL}/projects/${project.slug}`;
  const ld = [
    breadcrumbLd([
      { name: "Projects", path: "/projects" },
      { name: project.name, path: `/projects/${project.slug}` },
    ]),
    {
      "@type": project.type === "commercial" ? "Place" : "ApartmentComplex",
      name: project.name,
      url,
      description: project.seo.description ?? undefined,
      image: (project.seo.image ?? project.thumbnail)?.url,
      address: { "@type": "PostalAddress", streetAddress: project.address, addressLocality: project.location?.name ?? "Dhaka", addressCountry: "BD" },
      geo: project.lat != null && project.lng != null ? { "@type": "GeoCoordinates", latitude: project.lat, longitude: project.lng } : undefined,
    },
  ];
  return (
    <>
      <JsonLd data={ld} />
      <ProjectPage project={project} pageUrl={url} />
    </>
  );
}

export default function Page({ params }: PageProps<"/projects/[slug]">) {
  return (
    <Suspense fallback={<div className="pd-loading" aria-busy />}>
      <Content params={params} />
    </Suspense>
  );
}
