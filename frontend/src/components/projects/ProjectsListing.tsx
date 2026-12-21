import Image from "next/image";
import Link from "next/link";
import { HeroHeader } from "@/components/HeroHeader";
import { ImageGate } from "@/components/ImageGate";
import { Reveal } from "@/components/Reveal";
import { getCmsPage, getProjectFilters, getProjects, type Img } from "@/lib/projects";
import { ProjectCard } from "./ProjectCard";
import { LoadMoreLabel } from "./LoadMoreLabel";
import { ProjectFilters } from "./ProjectFilters";

export const DEFAULT_STATUS = "all";

type SP = { [key: string]: string | string[] | undefined };
const one = (v: string | string[] | undefined) => (Array.isArray(v) ? v[0] : v) ?? "";

/** Hero: heading + image come from the "projects" page in the admin. Cached, so it is part of the static shell. */
export async function ProjectsHero({ title }: { title?: string }) {
  const page = await getCmsPage("projects");
  const heading = title ?? ((page?.data.header_title as string | undefined) || "Exclusive Properties In Prime Locations");
  const image = page?.data.header_image as Img | undefined;
  return (
    <section className="phero">
      <ImageGate />
      <HeroHeader />
      {image && <Image src={image.url} alt="" fill priority sizes="100vw" className="phero-img" />}
      <div className="phero-inner">
        <h1>{heading}</h1>
      </div>
    </section>
  );
}

/** Filter bar + grid. Reads the URL filters, so it renders at request time inside <Suspense>. */
export async function ProjectsResults({ searchParams, presetStatus, basePath }: { searchParams: Promise<SP>; presetStatus?: string; basePath: string }) {
  const sp = await searchParams;
  const status = (one(sp.status) || presetStatus || DEFAULT_STATUS).toLowerCase();
  const location = one(sp.location);
  const type = one(sp.type);
  const q = one(sp.q).slice(0, 100);
  const page = Math.min(50, Math.max(1, parseInt(one(sp.page), 10) || 1));

  const [filters, list] = await Promise.all([getProjectFilters(), getProjects({ status, location, type, q, page })]);
  const { data, meta } = list;
  const filtered = !!(location || type || q) || (!!one(sp.status) && basePath === "/projects");
  const hasMore = data.length < meta.total;

  const moreParams = new URLSearchParams();
  if (one(sp.status)) moreParams.set("status", one(sp.status));
  if (location) moreParams.set("location", location);
  if (type) moreParams.set("type", type);
  if (q) moreParams.set("q", q);
  moreParams.set("page", String(page + 1));

  return (
    <>
      {(filtered || page > 1) && <meta name="robots" content="noindex, follow" />}
      <ProjectFilters
        statuses={filters?.statuses ?? []}
        locations={filters?.locations ?? []}
        types={filters?.types ?? []}
        current={{ status, location, type, q }}
        defaultStatus={presetStatus ?? DEFAULT_STATUS}
        clearHref={basePath}
      />
      <section className="pgrid-wrap" aria-live="polite">
        {data.length === 0 ? (
          <p className="pgrid-empty">No projects match your search. Try clearing a filter.</p>
        ) : (
          <ul className="pgrid">
            {data.map((p, i) => (
              <li key={p.slug}>
                <Reveal>
                  <ProjectCard project={p} priority={i < 2} />
                </Reveal>
              </li>
            ))}
          </ul>
        )}
        {hasMore && (
          <div className="pgrid-more">
            <Link href={`${basePath}?${moreParams}`} scroll={false} className="btn-outline">
              <LoadMoreLabel count={meta.total - data.length} />
            </Link>
          </div>
        )}
      </section>
    </>
  );
}
