import type { Metadata } from "next";
import { Suspense } from "react";
import { pageMeta } from "@/lib/seo";
import { ProjectsHero, ProjectsResults } from "@/components/projects/ProjectsListing";

export function generateMetadata(): Promise<Metadata> {
  return pageMeta({ title: "Completed Projects", description: "Completed residential and commercial projects by Shanta Holdings in Dhaka.", path: "/projects/completed" });
}

export default function Page({ searchParams }: PageProps<"/projects/completed">) {
  return (
    <>
      <ProjectsHero />
      <Suspense fallback={<div className="pf-fallback"><div className="pf-bar pf-skeleton" /></div>}>
        <ProjectsResults searchParams={searchParams} presetStatus="completed" basePath="/projects/completed" />
      </Suspense>
    </>
  );
}
