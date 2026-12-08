import type { Metadata } from "next";
import { Suspense } from "react";
import { pageMeta } from "@/lib/seo";
import { ProjectsHero, ProjectsResults } from "@/components/projects/ProjectsListing";

export function generateMetadata(): Promise<Metadata> {
  return pageMeta({ title: "Upcoming Projects", description: "Upcoming residential and commercial projects by Shanta Holdings in Dhaka.", path: "/projects/upcoming" });
}

export default function Page({ searchParams }: PageProps<"/projects/upcoming">) {
  return (
    <>
      <ProjectsHero />
      <Suspense fallback={<div className="pf-fallback"><div className="pf-bar pf-skeleton" /></div>}>
        <ProjectsResults searchParams={searchParams} presetStatus="upcoming" basePath="/projects/upcoming" />
      </Suspense>
    </>
  );
}
