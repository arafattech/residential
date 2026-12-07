import type { Metadata } from "next";
import { Suspense } from "react";
import { ProjectsHero, ProjectsResults } from "@/components/projects/ProjectsListing";
import { getCmsPage } from "@/lib/projects";

export async function generateMetadata(): Promise<Metadata> {
  const page = await getCmsPage("projects");
  return {
    title: page?.seo.title || "Projects",
    description: page?.seo.description || "Ongoing, upcoming and completed residential and commercial projects by Shanta Holdings in Dhaka.",
    alternates: { canonical: "/projects" },
  };
}

export default function ProjectsPage({ searchParams }: PageProps<"/projects">) {
  return (
    <>
      <ProjectsHero />
      <Suspense fallback={<div className="pf-bar pf-skeleton" />}>
        <ProjectsResults searchParams={searchParams} basePath="/projects" />
      </Suspense>
    </>
  );
}
