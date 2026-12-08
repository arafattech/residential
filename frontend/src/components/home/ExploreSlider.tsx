"use client";

import Image from "next/image";
import Link from "next/link";
import { useCallback, useEffect, useRef, useState } from "react";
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

/** How far (in original pixels at 1839 wide) and how small a card is, by its distance from the middle one. */
const SPREAD = [0, 890, 1708, 2461, 3159, 3806];
const SCALE = [1, 0.921, 0.842, 0.762, 0.683, 0.604];
const AUTO_MS = 3000;

function place(d: number) {
  const a = Math.min(Math.abs(d), SPREAD.length - 1);
  const lo = Math.floor(a);
  const f = a - lo;
  const hi = Math.min(lo + 1, SPREAD.length - 1);
  const x = (SPREAD[lo] + (SPREAD[hi] - SPREAD[lo]) * f) * Math.sign(d);
  const sc = SCALE[lo] + (SCALE[hi] - SCALE[lo]) * f;
  return { x, sc, z: 20 - Math.round(a) };
}

export function ExploreSlider({ data }: { data: Data }) {
  const items = data.items;
  const n = items.length;
  const start = Math.min(1, n - 1);
  const [pos, setPos] = useState({ i: start, prev: start }); // prev: where it was, to spot cards that wrap round
  const i = pos.i;
  const [near, setNear] = useState(false);
  const [onScreen, setOnScreen] = useState(false);
  const section = useRef<HTMLElement>(null);
  const stage = useRef<HTMLDivElement>(null);

  useEffect(() => {
    const el = section.current;
    if (!el) return;
    const io = new IntersectionObserver(([e]) => {
      setOnScreen(e.isIntersecting);
      if (e.isIntersecting) setNear(true);
    }, { rootMargin: "300px" });
    io.observe(el);
    return () => io.disconnect();
  }, []);

  // the row goes on by itself every few seconds, round and round
  useEffect(() => {
    if (n < 2 || !onScreen || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const t = window.setTimeout(() => setPos((p) => ({ i: (p.i + 1) % n, prev: p.i })), AUTO_MS);
    return () => clearTimeout(t);
  }, [i, n, onScreen]);

  // the row rises into place while the section scrolls into view
  useEffect(() => {
    const sec = section.current;
    const box = stage.current;
    if (!sec || !box || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    let raf = 0;
    const update = () => {
      raf = 0;
      const vh = window.innerHeight;
      const top = sec.getBoundingClientRect().top;
      const p = Math.min(1, Math.max(0, (0.72 * vh - top) / (0.554 * vh)));
      box.style.setProperty("--ex-y", `${(0.49 * vh * Math.pow(1 - p, 1.5)).toFixed(1)}px`);
    };
    const onScroll = () => {
      if (!raf) raf = requestAnimationFrame(update);
    };
    update();
    window.addEventListener("scroll", onScroll, { passive: true });
    window.addEventListener("resize", onScroll);
    return () => {
      window.removeEventListener("scroll", onScroll);
      window.removeEventListener("resize", onScroll);
      if (raf) cancelAnimationFrame(raf);
    };
  }, []);

  const go = useCallback((k: number) => setPos((p) => ({ i: ((k % n) + n) % n, prev: p.i })), [n]);
  if (!n) return null;

  // shortest way round for every card, so the one that leaves on one side comes back on the other side unseen
  const rel = (k: number, at = i) => {
    let d = (k - at) % n;
    if (d > n / 2) d -= n;
    if (d < -n / 2) d += n;
    return d;
  };

  return (
    <section ref={section} className="ex" aria-roledescription="carousel" aria-label={data.title || "Explore"}>
      <h2 className="ex-title">{data.title || "Explore"}</h2>
      <div className="ex-stage" ref={stage}>
        <ul className="ex-track">
          {items.map((it, k) => {
            const d = rel(k);
            const active = d === 0;
            const { x, sc, z } = place(d);
            const jumped = Math.abs(rel(k, pos.prev) - d) > 1.5;
            const body = (
              <>
                <span className="ex-cap ex-cap--fill" aria-hidden>
                  {it.title}
                </span>
                <Panel item={it} active={active} near={near && Math.abs(d) <= 1} />
                <span className="ex-cap ex-cap--line">{it.title}</span>
              </>
            );
            const external = it.url?.startsWith("http");
            return (
              <li
                key={k}
                data-active={active}
                data-jump={jumped}
                style={{ transform: `translateX(calc(${x} * var(--u))) scale(${sc})`, zIndex: z }}
                onClick={() => !active && go(k)}
                aria-hidden={Math.abs(d) > 1}
              >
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
          <svg width="41" height="14" viewBox="0 0 41 14" fill="none" stroke="currentColor" strokeWidth="1.3"><path d="M41 7H1M7 1 1 7l6 6" /></svg>
        </button>
        <button type="button" onClick={() => go(i + 1)} aria-label="Next">
          <svg width="41" height="14" viewBox="0 0 41 14" fill="none" stroke="currentColor" strokeWidth="1.3"><path d="M0 7h40M34 1l6 6-6 6" /></svg>
        </button>
      </div>
    </section>
  );
}
