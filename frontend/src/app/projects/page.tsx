import type { Metadata } from "next";
import { Suspense } from "react";
import { ProjectsHero, ProjectsResults } from "@/components/projects/ProjectsListing";
import { getCmsPage } from "@/lib/projects";
import { pageMeta } from "@/lib/seo";

export async function generateMetadata(): Promise<Metadata> {
  const page = await getCmsPage("projects");
  return pageMeta({
    title: page?.seo.title || "Projects",
    description: page?.seo.description || "Ongoing, upcoming and completed residential and commercial projects by Shanta Holdings in Dhaka.",
    path: "/projects",
    image: page?.seo.image,
  });
}

export default function ProjectsPage({ searchParams }: PageProps<"/projects">) {
  return (
    <>
      <ProjectsHero />
      <Suspense fallback={<div className="pf-fallback"><div className="pf-bar pf-skeleton" /></div>}>
        <ProjectsResults searchParams={searchParams} basePath="/projects" />
      </Suspense>
    </>
  );
}
