import Link from "next/link";
import { Pic } from "@/components/Pic";
import { Reveal } from "@/components/Reveal";
import type { HomeBlock } from "@/lib/projects";

type Data = Extract<HomeBlock, { type: "connect" }>["data"];

export function HomeConnect({ data }: { data: Data }) {
  return (
    <section className="hc">
      <Reveal className="hc-body">
        <h2>{data.title || "Let’s Connect"}</h2>
        <ul>
          {data.links.map((l) => (
            <li key={l.title}>
              <Link href={l.url || "#"}>
                <span className="hc-row">
                  <b>{l.title}</b>
                  <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="1.4" aria-hidden><path d="M3 13 13 3M5 3h8v8" /></svg>
                </span>
                {l.brief && <span className="hc-brief">{l.brief}</span>}
              </Link>
            </li>
          ))}
        </ul>
      </Reveal>
      {data.image && (
        <div className="hc-img">
          <Pic img={data.image} cover sizes="(min-width:1024px) 50vw, 100vw" />
        </div>
      )}
    </section>
  );
}
