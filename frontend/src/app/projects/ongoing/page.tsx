import type { Metadata } from "next";
import { Suspense } from "react";
import { pageMeta } from "@/lib/seo";
import { ProjectsHero, ProjectsResults } from "@/components/projects/ProjectsListing";

export function generateMetadata(): Promise<Metadata> {
  return pageMeta({ title: "Ongoing Projects", description: "Ongoing residential and commercial projects by Shanta Holdings in Dhaka.", path: "/projects/ongoing" });
}

export default function Page({ searchParams }: PageProps<"/projects/ongoing">) {
  return (
    <>
      <ProjectsHero />
      <Suspense fallback={<div className="pf-fallback"><div className="pf-bar pf-skeleton" /></div>}>
        <ProjectsResults searchParams={searchParams} presetStatus="ongoing" basePath="/projects/ongoing" />
      </Suspense>
    </>
  );
}
