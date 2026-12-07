"use client";

import Image from "next/image";
import Link from "next/link";
import { useEffect, useRef, useState } from "react";
import type { HomeBlock } from "@/lib/projects";

type Data = Extract<HomeBlock, { type: "explore" }>["data"];
type Item = Data["items"][number];

/** `near`: the section is close to the screen. Videos are not requested before that (the page loads faster). */
function Panel({ item, active, near }: { item: Item; active: boolean; near: boolean }) {
  const v = useRef<HTMLVideoElement>(null);
  useEffect(() => {
    const el = v.current;
    if (!el) return;
    if (active) el.play().catch(() => {});
    else el.pause();
  }, [active, near]);
  return (
    <div className="ex-media">
      {item.image && <Image src={item.image.url} alt="" fill sizes="50vw" style={{ objectFit: "cover" }} />}
      {item.video_url && near && <video ref={v} src={item.video_url} muted loop playsInline preload="metadata" aria-hidden />}
    </div>
  );
}

export function ExploreSlider({ data }: { data: Data }) {
  const items = data.items;
  const n = items.length;
  const [i, setI] = useState(Math.min(1, n - 1));
  const [near, setNear] = useState(false);
  const section = useRef<HTMLElement>(null);
  useEffect(() => {
    const el = section.current;
    if (!el) return;
    const io = new IntersectionObserver(([e]) => e.isIntersecting && (setNear(true), io.disconnect()), { rootMargin: "300px" });
    io.observe(el);
    return () => io.disconnect();
  }, []);
  if (!n) return null;
  const go = (k: number) => setI(((k % n) + n) % n);

  return (
    <section ref={section} className="ex" aria-roledescription="carousel" aria-label={data.title || "Explore"}>
      <h2 className="ex-title">{data.title || "Explore"}</h2>
      <div className="ex-stage">
        <ul className="ex-track" style={{ ["--i" as string]: i }}>
          {items.map((it, k) => {
            const active = k === i;
            const body = (
              <>
                <Panel item={it} active={active} near={near && Math.abs(k - i) <= 1} />
                <span className="ex-caption">{it.title}</span>
              </>
            );
            const external = it.url?.startsWith("http");
            return (
              <li key={k} data-active={active} data-near={Math.abs(k - i) === 1} onClick={() => !active && go(k)} aria-hidden={!active && Math.abs(k - i) > 1}>
                {active && it.url ? (
                  external ? (
                    <a href={it.url} target="_blank" rel="noopener noreferrer" className="ex-card">{body}</a>
                  ) : (
                    <Link href={it.url} className="ex-card">{body}</Link>
                  )
                ) : (
                  <div className="ex-card">{body}</div>
                )}
              </li>
            );
          })}
        </ul>
      </div>
      <div className="ex-nav">
        <button type="button" onClick={() => go(i - 1)} aria-label="Previous">
          <svg width="26" height="14" viewBox="0 0 26 14" fill="none" stroke="currentColor" strokeWidth="1.4"><path d="M26 7H1M7 1 1 7l6 6" /></svg>
        </button>
        <button type="button" onClick={() => go(i + 1)} aria-label="Next">
          <svg width="26" height="14" viewBox="0 0 26 14" fill="none" stroke="currentColor" strokeWidth="1.4"><path d="M0 7h25M19 1l6 6-6 6" /></svg>
        </button>
      </div>
    </section>
  );
}
