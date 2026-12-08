import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { Reveal } from "@/components/Reveal";
import { JsonLd } from "@/components/seo/JsonLd";
import { ProjectCard } from "@/components/projects/ProjectCard";
import { ProjectsHero } from "@/components/projects/ProjectsListing";
import { getProjectFilters, getProjects } from "@/lib/projects";
import { breadcrumbLd, pageMeta, SITE_URL } from "@/lib/seo";

/** Landing page for one area: "Projects in Gulshan". Indexable, so people searching an area find it. */
async function load(slug: string) {
  const filters = await getProjectFilters();
  const location = filters?.locations.find((l) => l.slug === slug);
  if (!location) return null;
  const list = await getProjects({ status: "all", location: slug, page: 5 });
  return { location, list };
}

export async function generateStaticParams() {
  const filters = await getProjectFilters();
  const locations = filters?.locations ?? [];
  // a dynamic route needs at least one entry to prerender (empty on a fresh database); the page itself checks the location exists
  return locations.length ? locations.map((l) => ({ slug: l.slug })) : [{ slug: "none" }];
}

export async function generateMetadata({ params }: PageProps<"/projects/location/[slug]">): Promise<Metadata> {
  const { slug } = await params;
  const data = await load(slug);
  if (!data) return { title: "Not found", robots: { index: false, follow: false } };
  const { location, list } = data;
  return pageMeta({
    title: `Projects in ${location.name}, Dhaka`,
    description: `${list.meta.total} residential and commercial project${list.meta.total === 1 ? "" : "s"} by Shanta Holdings in ${location.name}, Dhaka. See ongoing, upcoming and completed developments.`,
    path: `/projects/location/${slug}`,
    image: list.data[0]?.image,
  });
}

async function Content({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const data = await load(slug);
  if (!data) notFound();
  const { location, list } = data;
  return (
    <>
      <JsonLd
        data={[
          breadcrumbLd([
            { name: "Projects", path: "/projects" },
            { name: location.name, path: `/projects/location/${slug}` },
          ]),
          {
            "@type": "CollectionPage",
            name: `Projects in ${location.name}`,
            url: `${SITE_URL}/projects/location/${slug}`,
            mainEntity: { "@type": "ItemList", itemListElement: list.data.map((p, i) => ({ "@type": "ListItem", position: i + 1, url: `${SITE_URL}/projects/${p.slug}`, name: p.name })) },
          },
        ]}
      />
      <ProjectsHero title={`Projects in ${location.name}`} />
      <section className="pgrid-wrap">
        <ul className="pgrid">
          {list.data.map((p, i) => (
            <li key={p.slug}>
              <Reveal>
                <ProjectCard project={p} priority={i < 2} />
              </Reveal>
            </li>
          ))}
        </ul>
      </section>
    </>
  );
}

export default function Page({ params }: PageProps<"/projects/location/[slug]">) {
  return (
    <Suspense fallback={<div className="pd-loading" aria-busy />}>
      <Content params={params} />
    </Suspense>
  );
}
