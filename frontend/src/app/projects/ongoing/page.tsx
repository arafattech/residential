import type { Metadata } from "next";
import { Suspense } from "react";
import { ProjectsHero, ProjectsResults } from "@/components/projects/ProjectsListing";

export const metadata: Metadata = {
  title: "Ongoing Projects",
  description: "Ongoing residential and commercial projects by Shanta Holdings in Dhaka.",
  alternates: { canonical: "/projects/ongoing" },
};

export default function Page({ searchParams }: PageProps<"/projects/ongoing">) {
  return (
    <>
      <ProjectsHero />
      <Suspense fallback={<div className="pf-bar pf-skeleton" />}>
        <ProjectsResults searchParams={searchParams} presetStatus="ongoing" basePath="/projects/ongoing" />
      </Suspense>
    </>
  );
}
