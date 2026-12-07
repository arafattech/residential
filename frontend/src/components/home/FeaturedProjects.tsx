"use client";

import Image from "next/image";
import Link from "next/link";
import { useEffect, useState } from "react";
import { LazyVideo } from "@/components/LazyVideo";
import type { HomeBlock } from "@/lib/projects";

type Data = Extract<HomeBlock, { type: "featured_projects" }>["data"];

const AUTO_MS = 8000;

export function FeaturedProjects({ data }: { data: Data }) {
  const items = data.items;
  const [i, setI] = useState(0);
  const [paused, setPaused] = useState(false);
  const n = items.length;

  useEffect(() => {
    if (paused || n < 2 || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const t = window.setTimeout(() => setI((x) => (x + 1) % n), AUTO_MS);
    return () => clearTimeout(t);
  }, [i, paused, n]);

  if (!n) return null;
  const cur = items[i];

  return (
    <section className="fp" aria-roledescription="carousel" aria-label={data.title || "Featured Projects"} onMouseEnter={() => setPaused(true)} onMouseLeave={() => setPaused(false)}>
      {items.map((p, k) => (
        <div className="fp-slide" data-active={k === i} key={p.slug} aria-hidden={k !== i}>
          {p.image && <Image src={p.image.url} alt="" fill sizes="100vw" className="fp-bg" priority={k === 0} />}
          {p.mobile_image && <Image src={p.mobile_image.url} alt="" fill sizes="100vw" className="fp-bg fp-bg--m" />}
        </div>
      ))}
      <div className="fp-shade" />
      <div className="fp-text">
        <p className="fp-label">{data.title || "Featured Projects"}</p>
        <p className="fp-type">{cur.type}</p>
        <h2 key={cur.slug} className="fp-name">
          {cur.name}
        </h2>
        <p className="fp-addr">{cur.address}</p>
        <Link href={`/projects/${cur.slug}`} className="fp-link">
          <span className="fp-dot" /> View Project
        </Link>
        <div className="fp-nav">
          <button type="button" onClick={() => setI((i - 1 + n) % n)} aria-label="Previous project">
            <svg width="26" height="14" viewBox="0 0 26 14" fill="none" stroke="currentColor" strokeWidth="1.4"><path d="M26 7H1M7 1 1 7l6 6" /></svg>
          </button>
          <button type="button" onClick={() => setI((i + 1) % n)} aria-label="Next project">
            <svg width="26" height="14" viewBox="0 0 26 14" fill="none" stroke="currentColor" strokeWidth="1.4"><path d="M0 7h25M19 1l6 6-6 6" /></svg>
          </button>
        </div>
        <div className="fp-dashes" role="tablist" aria-label="Choose project">
          {items.map((p, k) => (
            <button key={p.slug} type="button" role="tab" aria-selected={k === i} aria-label={p.name} data-active={k === i} onClick={() => setI(k)} />
          ))}
        </div>
      </div>
      {(cur.video_url || cur.video_poster) && (
        <div className="fp-pop" key={`pop-${cur.slug}`}>
          {cur.video_url ? <LazyVideo src={cur.video_url} poster={cur.video_poster?.url} /> : cur.video_poster && <Image src={cur.video_poster.url} alt="" fill sizes="30vw" style={{ objectFit: "cover" }} />}
        </div>
      )}
    </section>
  );
}
