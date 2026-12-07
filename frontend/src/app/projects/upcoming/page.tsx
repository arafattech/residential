import type { Metadata } from "next";
import { Suspense } from "react";
import { ProjectsHero, ProjectsResults } from "@/components/projects/ProjectsListing";

export const metadata: Metadata = {
  title: "Upcoming Projects",
  description: "Upcoming residential and commercial projects by Shanta Holdings in Dhaka.",
  alternates: { canonical: "/projects/upcoming" },
};

export default function Page({ searchParams }: PageProps<"/projects/upcoming">) {
  return (
    <>
      <ProjectsHero />
      <Suspense fallback={<div className="pf-bar pf-skeleton" />}>
        <ProjectsResults searchParams={searchParams} presetStatus="upcoming" basePath="/projects/upcoming" />
      </Suspense>
    </>
  );
}
