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
import { getHome, getProjectFilters, getProjectPins, type HomeBlock } from "@/lib/projects";

const SITE_URL = (process.env.NEXT_PUBLIC_SITE_URL ?? "http://localhost:3000").replace(/\/$/, "");

export async function generateMetadata(): Promise<Metadata> {
  const home = await getHome().catch(() => null);
  const seo = home?.seo;
  return {
    title: seo?.title || undefined,
    description: seo?.description || undefined,
    alternates: { canonical: "/" },
    openGraph: seo?.image ? { images: [{ url: seo.image.url, width: seo.image.width ?? undefined, height: seo.image.height ?? undefined }] } : undefined,
  };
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
  const { site, social, contact, theme } = layout;
  const sameAs = Object.values(social).filter(Boolean);
  const jsonLd = {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "Organization",
        name: site.site_name,
        url: SITE_URL,
        logo: theme.logo_light ?? undefined,
        sameAs,
        contactPoint: contact.hotline ? [{ "@type": "ContactPoint", telephone: contact.hotline, contactType: "customer service", areaServed: "BD" }] : undefined,
      },
      { "@type": "WebSite", name: site.site_name, url: SITE_URL },
    ],
  };

  return (
    <>
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd).replace(/</g, "\\u003c") }} />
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
