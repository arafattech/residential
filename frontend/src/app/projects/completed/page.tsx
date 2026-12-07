import type { Metadata } from "next";
import { Suspense } from "react";
import { ProjectsHero, ProjectsResults } from "@/components/projects/ProjectsListing";

export const metadata: Metadata = {
  title: "Completed Projects",
  description: "Completed residential and commercial projects by Shanta Holdings in Dhaka.",
  alternates: { canonical: "/projects/completed" },
};

export default function Page({ searchParams }: PageProps<"/projects/completed">) {
  return (
    <>
      <ProjectsHero />
      <Suspense fallback={<div className="pf-bar pf-skeleton" />}>
        <ProjectsResults searchParams={searchParams} presetStatus="completed" basePath="/projects/completed" />
      </Suspense>
    </>
  );
}
