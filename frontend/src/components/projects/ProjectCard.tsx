import Image from "next/image";
import Link from "next/link";
import type { ProjectCardData } from "@/lib/projects";

export function ProjectCard({ project, priority = false, sizes = "(min-width: 1024px) 40vw, 100vw" }: { project: ProjectCardData; priority?: boolean; sizes?: string }) {
  return (
    <Link href={`/projects/${project.slug}`} className="pcard" data-cursor="View Details">
      <div className="pcard-img">
        {project.image ? (
          <Image src={project.image.url} alt={project.image.alt || project.name} fill sizes={sizes} priority={priority} />
        ) : (
          <div className="pcard-empty" />
        )}
        {project.sold_out && <span className="pcard-flag">Sold out</span>}
      </div>
      <h2>{project.name}</h2>
      <p>{project.address}</p>
    </Link>
  );
}
