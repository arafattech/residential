import type { Metadata } from "next";
import { Suspense } from "react";
import { Businesses } from "@/components/home/Businesses";
import { ExploreSlider } from "@/components/home/ExploreSlider";
import { FeaturedProjects } from "@/components/home/FeaturedProjects";
import { HomeConnect } from "@/components/home/HomeConnect";
import { HomeHero } from "@/components/home/HomeHero";
import { HomeIntro } from "@/components/home/HomeIntro";
import { HomeStats } from "@/components/home/HomeStats";
import { ProjectsMap } from "@/components/home/ProjectsMap";
import { getLayout } from "@/lib/api";
import { pageMeta } from "@/lib/seo";
import { getHome, getProjectFilters, getProjectPins, type HomeBlock } from "@/lib/projects";

export async function generateMetadata(): Promise<Metadata> {
  const home = await getHome().catch(() => null);
  const seo = home?.seo;
  return pageMeta({ title: seo?.title, description: seo?.description, path: "/", image: seo?.image });
}

async function MapBlock({ data }: { data: Extract<HomeBlock, { type: "projects_map" }>["data"] }) {
  const [pins, filters] = await Promise.all([getProjectPins(), getProjectFilters()]);
  return <ProjectsMap title={data.title || "Projects"} pins={pins ?? []} statuses={filters?.statuses ?? []} locations={filters?.locations ?? []} types={filters?.types ?? []} />;
}

function Block({ block }: { block: HomeBlock }) {
  switch (block.type) {
    case "hero":
      return <HomeHero title={block.data.title || ""} slides={block.data.slides.map((s) => s.image)} />;
    case "intro":
      return <HomeIntro data={block.data} />;
    case "featured_projects":
      return <FeaturedProjects data={block.data} />;
    case "stats":
      return <HomeStats data={block.data} />;
    case "projects_map":
      return (
        <Suspense fallback={<div className="pmap-wrap" />}>
          <MapBlock data={block.data} />
        </Suspense>
      );
    case "explore":
      return <ExploreSlider data={block.data} />;
    case "businesses":
      return <Businesses data={block.data} />;
    case "connect":
      return <HomeConnect data={block.data} />;
    default:
      return null;
  }
}

export default async function Home() {
  const [home, layout] = await Promise.all([getHome().catch(() => null), getLayout()]);
  const { site } = layout;

  return (
    <>
      {home && home.blocks.length > 0 ? (
        home.blocks.map((b) => <Block key={b.id} block={b} />)
      ) : (
        <section className="flex min-h-screen flex-col items-center justify-center gap-4 px-[var(--gutter)] text-center">
          <h1 className="m-0 text-5xl font-medium uppercase tracking-[0.25em] md:text-7xl">{site.site_name}</h1>
          <p className="m-0 text-xl tracking-[0.4em] text-accent">{site.tagline}</p>
        </section>
      )}
    </>
  );
}
