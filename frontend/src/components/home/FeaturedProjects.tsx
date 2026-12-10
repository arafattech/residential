"use client";

import Image from "next/image";
import Link from "next/link";
import { useCallback, useEffect, useRef, useState } from "react";
import { LazyVideo } from "@/components/LazyVideo";
import type { HomeBlock } from "@/lib/projects";

type Data = Extract<HomeBlock, { type: "featured_projects" }>["data"];

const AUTO_MS = 8000;
const SWAP_MS = 550;

export function FeaturedProjects({ data }: { data: Data }) {
  const items = data.items;
  const n = items.length;
  const [cur, setCur] = useState(0);
  const [prev, setPrev] = useState<number | null>(null);
  const [txt, setTxt] = useState(0); // which project the words show (changes in the middle of the fade)
  const [fade, setFade] = useState(false);
  const [gen, setGen] = useState(0); // 0 = first paint, no movement
  const timers = useRef<number[]>([]);

  const go = useCallback(
    (k: number) => {
      if (n < 2 || k === cur) return;
      timers.current.forEach(clearTimeout);
      setPrev(cur);
      setCur(k);
      setGen((g) => g + 1);
      setFade(true);
      timers.current = [
        window.setTimeout(() => {
          setTxt(k);
          setFade(false);
        }, SWAP_MS),
        window.setTimeout(() => setPrev(null), 1700),
      ];
    },
    [cur, n],
  );

  useEffect(() => {
    if (n < 2 || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const t = window.setTimeout(() => go((cur + 1) % n), AUTO_MS);
    return () => clearTimeout(t);
  }, [cur, gen, n, go]);

  useEffect(() => () => timers.current.forEach(clearTimeout), []);

  if (!n) return null;
  const shown = items[txt] ?? items[0];
  const pop = (k: number, state: "in" | "out") => {
    const p = items[k];
    if (!p || !(p.video_url || p.video_poster)) return null;
    return (
      <div className="fp-pop-item" data-state={state} key={`${p.slug}-${state}`}>
        {p.video_url ? <LazyVideo src={p.video_url} poster={p.video_poster?.url} /> : p.video_poster && <Image src={p.video_poster.url} alt="" fill sizes="30vw" quality={85} style={{ objectFit: "cover" }} />}
      </div>
    );
  };

  return (
    <section className="fp" data-gen={gen} aria-roledescription="carousel" aria-label={data.title || "Featured Projects"}>
      {items.map((p, k) => (
        <div className="fp-slide" data-state={k === cur ? "in" : k === prev ? "out" : "off"} key={p.slug} aria-hidden={k !== cur}>
          <div className="fp-img">
            {p.image && <Image src={p.image.url} alt="" fill sizes="100vw" quality={90} className="fp-bg" priority={k === 0} />}
            {p.mobile_image && <Image src={p.mobile_image.url} alt="" fill sizes="100vw" quality={90} className="fp-bg fp-bg--m" />}
          </div>
        </div>
      ))}
      <div className="fp-text" data-fade={fade}>
        <p className="fp-label">{data.title || "Featured Projects"}</p>
        <p className="fp-type">{shown.type}</p>
        <h2 className="fp-name">{shown.name}</h2>
        <p className="fp-addr">{shown.address}</p>
        <Link href={`/projects/${shown.slug}`} className="fp-link">
          <span className="fp-dot" /> View Project
        </Link>
      </div>
      <div className="fp-ctrl">
        <div className="fp-nav">
          <button type="button" onClick={() => go((cur - 1 + n) % n)} aria-label="Previous project">
            <svg width="40" height="14" viewBox="0 0 40 14" fill="none" stroke="currentColor" strokeWidth="1.3"><path d="M40 7H1M7 1 1 7l6 6" /></svg>
          </button>
          <button type="button" onClick={() => go((cur + 1) % n)} aria-label="Next project">
            <svg width="40" height="14" viewBox="0 0 40 14" fill="none" stroke="currentColor" strokeWidth="1.3"><path d="M0 7h39M33 1l6 6-6 6" /></svg>
          </button>
        </div>
        <div className="fp-dashes" role="tablist" aria-label="Choose project">
          {items.map((p, k) => (
            <button key={p.slug} type="button" role="tab" aria-selected={k === cur} aria-label={p.name} data-active={k === cur} onClick={() => go(k)}>
              {k === cur && <i key={`${cur}-${gen}`} />}
            </button>
          ))}
        </div>
      </div>
      <div className="fp-pop">
        {prev !== null && pop(prev, "out")}
        {pop(cur, "in")}
      </div>
    </section>
  );
}
