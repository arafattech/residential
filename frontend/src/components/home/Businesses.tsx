"use client";

import Image from "next/image";
import { useEffect, useRef, useState, type PointerEvent } from "react";
import type { HomeBlock } from "@/lib/projects";

type Data = Extract<HomeBlock, { type: "businesses" }>["data"];

export function Businesses({ data }: { data: Data }) {
  const n = data.items.length;
  // three copies side by side so the row can go round and round (like the original); the middle copy is the real one
  const [pos, setPos] = useState(n);
  const [anim, setAnim] = useState(false);
  const [open, setOpen] = useState<number | null>(null);
  const drag = useRef<{ x: number; moved: boolean } | null>(null);
  const title = useRef<HTMLHeadingElement>(null);

  // the big title slides in from the left the first time it comes into view (the original does the same)
  useEffect(() => {
    const el = title.current;
    if (!el || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    if (el.getBoundingClientRect().top < window.innerHeight) return;
    el.dataset.slide = "out";
    const io = new IntersectionObserver(([e]) => {
      if (!e.isIntersecting) return;
      el.dataset.slide = "in";
      io.disconnect();
    });
    io.observe(el);
    return () => io.disconnect();
  }, []);

  const go = (d: 1 | -1) => {
    if (n < 2) return;
    setAnim(true);
    setPos((p) => p + d);
  };
  const settle = () => {
    // after the slide ends, silently jump back into the middle copy
    if (pos >= 2 * n || pos < n) {
      setAnim(false);
      setPos(((pos % n) + n) % n + n);
    }
  };
  const down = (e: PointerEvent) => {
    drag.current = { x: e.clientX, moved: false };
  };
  const up = (e: PointerEvent) => {
    const d = drag.current;
    drag.current = null;
    if (!d) return;
    const dx = e.clientX - d.x;
    if (Math.abs(dx) > 50) {
      d.moved = true;
      drag.current = null;
      go(dx < 0 ? 1 : -1);
      suppress.current = true;
      setTimeout(() => (suppress.current = false), 0);
    }
  };
  const suppress = useRef(false);

  const card = (b: Data["items"][number], k: number, copy: number) => {
    const real = copy === 1;
    const isOpen = open === k;
    return (
      <li key={`${copy}-${k}`} className="bz-card" data-open={isOpen} inert={!real} aria-hidden={!real || undefined}>
        {b.image && <Image src={b.image.url} alt="" fill sizes="(min-width:1024px) 22vw, 70vw" quality={85} style={{ objectFit: "cover" }} draggable={false} />}
        <button
          type="button"
          className="bz-plus"
          onClick={() => setOpen(isOpen ? null : k)}
          aria-expanded={isOpen}
          aria-controls={real ? `bz-${k}` : undefined}
          aria-label={`${isOpen ? "Hide" : "Show"} ${b.name} companies`}
        >
          +
        </button>
        <div className="bz-content" id={real ? `bz-${k}` : undefined}>
          <h3 className="bz-name">{b.name}</h3>
          <ul className="bz-links">
            {b.companies.map((c) => (
              <li key={c.label}>
                <a href={c.url} target="_blank" rel="noopener noreferrer" draggable={false}>
                  {c.label}
                  <svg width="11" height="11" viewBox="0 0 11 11" fill="none" stroke="currentColor" strokeWidth="1.2" aria-hidden>
                    <path d="M1 10 10 1M3 1h7v7" />
                  </svg>
                </a>
              </li>
            ))}
          </ul>
        </div>
      </li>
    );
  };

  return (
    <section className="bz">
      <h2 className="bz-title" ref={title} data-text={data.title || "Businesses"}>
        {data.title || "Businesses"}
      </h2>
      <div className="bz-viewport" onPointerDown={down} onPointerUp={up} onClickCapture={(e) => suppress.current && (e.preventDefault(), e.stopPropagation())}>
        <ul className="bz-track" data-anim={anim} style={{ "--bz-i": pos } as React.CSSProperties} onTransitionEnd={(e) => e.target === e.currentTarget && settle()}>
          {[0, 1, 2].flatMap((copy) => data.items.map((b, k) => card(b, k, copy)))}
        </ul>
      </div>
      <div className="bz-nav">
        <button type="button" onClick={() => go(-1)} aria-label="Previous">
          <svg width="26" height="14" viewBox="0 0 26 14" fill="none" stroke="currentColor" strokeWidth="1.4"><path d="M26 7H1M7 1 1 7l6 6" /></svg>
        </button>
        <button type="button" onClick={() => go(1)} aria-label="Next">
          <svg width="26" height="14" viewBox="0 0 26 14" fill="none" stroke="currentColor" strokeWidth="1.4"><path d="M0 7h25M19 1l6 6-6 6" /></svg>
        </button>
      </div>
    </section>
  );
}
