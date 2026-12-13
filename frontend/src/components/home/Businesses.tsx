"use client";

import Image from "next/image";
import { useEffect, useRef, useState, type PointerEvent } from "react";
import type { HomeBlock } from "@/lib/projects";

type Data = Extract<HomeBlock, { type: "businesses" }>["data"];

/** How fast the row drifts left by itself, in cards per second. */
const DRIFT = 0.22;
/** An arrow click or a swipe moves the row one card, over this many milliseconds. */
const STEP_MS = 350;

export function Businesses({ data }: { data: Data }) {
  const n = data.items.length;
  // The row never ends: copies of the cards sit side by side and the position jumps back by one copy (n cards)
  // whenever it has left the middle range [n, 2n). The cards on screen are then always the same as before the jump.
  // The row starts in copy 1, so it needs 2n cards before the screen's worth (up to ~7 cards) at the far end.
  const copies = 2 + Math.ceil(7 / Math.max(n, 1));
  const [open, setOpen] = useState<number | null>(null);
  const drag = useRef<{ x: number } | null>(null);
  const suppress = useRef(false);
  const title = useRef<HTMLHeadingElement>(null);
  const section = useRef<HTMLElement>(null);
  const track = useRef<HTMLUListElement>(null);
  // position of the row in cards (can be a fraction), the arrow/swipe move in progress, and what holds the drift
  const pos = useRef(n);
  const step = useRef<{ from: number; to: number; t0: number } | null>(null);
  const hold = useRef({ hover: false, focus: false, open: false });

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

  // an opened card stays where it is, so its links can be read and clicked
  useEffect(() => {
    hold.current.open = open !== null;
  }, [open]);

  // The row moves left by itself, round and round, while the section is on screen. It stands still under the mouse,
  // with keyboard focus inside, while a card is open, and for people who asked their system for less motion.
  useEffect(() => {
    const el = track.current;
    const root = section.current;
    if (!el || !root || n === 0) return;
    const still = window.matchMedia("(prefers-reduced-motion: reduce)");
    let raf = 0;
    let last = 0;
    const frame = (t: number) => {
      raf = requestAnimationFrame(frame);
      const dt = Math.min(t - last, 100) / 1000; // a long pause (tab in the background) must not make the row jump
      last = t;
      const s = step.current;
      if (s) {
        const k = Math.min(1, (t - s.t0) / STEP_MS);
        pos.current = s.from + (s.to - s.from) * (1 - (1 - k) ** 3);
        if (k === 1) step.current = null;
      } else {
        const h = hold.current;
        if (still.matches || h.hover || h.focus || h.open) return;
        pos.current += DRIFT * dt;
      }
      if (!step.current) {
        if (pos.current >= 2 * n) pos.current -= n;
        else if (pos.current < n) pos.current += n;
      }
      el.style.transform = `translate3d(calc(${pos.current} * -1 * (var(--bz-w) + 20px)), 0, 0)`;
    };
    const io = new IntersectionObserver(([e]) => {
      cancelAnimationFrame(raf);
      if (!e.isIntersecting) return;
      last = performance.now();
      raf = requestAnimationFrame(frame);
    });
    io.observe(root);
    return () => {
      io.disconnect();
      cancelAnimationFrame(raf);
    };
  }, [n]);

  const go = (d: 1 | -1) => {
    if (n < 2) return;
    const s = step.current;
    step.current = { from: pos.current, to: (s ? s.to : pos.current) + d, t0: performance.now() };
  };
  const down = (e: PointerEvent) => {
    drag.current = { x: e.clientX };
  };
  const up = (e: PointerEvent) => {
    const d = drag.current;
    drag.current = null;
    if (!d) return;
    const dx = e.clientX - d.x;
    if (Math.abs(dx) > 50) {
      go(dx < 0 ? 1 : -1);
      suppress.current = true;
      setTimeout(() => (suppress.current = false), 0);
    }
  };

  const card = (b: Data["items"][number], k: number, copy: number) => {
    // only copy 1 is for screen readers and the tab key; the others are the same cards again, just for the eye
    const real = copy === 1;
    const isOpen = open === k;
    const tab = real ? undefined : -1;
    return (
      <li key={`${copy}-${k}`} className="bz-card" data-open={isOpen} aria-hidden={!real || undefined}>
        {b.image && <Image src={b.image.url} alt="" fill sizes="(min-width:1024px) 35vw, 75vw" quality={90} style={{ objectFit: "cover" }} draggable={false} />}
        <button
          type="button"
          className="bz-plus"
          tabIndex={tab}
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
                <a href={c.url} target="_blank" rel="noopener noreferrer" tabIndex={tab} draggable={false}>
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
    <section className="bz" ref={section}>
      <h2 className="bz-title" ref={title} data-text={data.title || "Businesses"}>
        {data.title || "Businesses"}
      </h2>
      <div
        className="bz-viewport"
        onPointerDown={down}
        onPointerUp={up}
        onPointerEnter={() => (hold.current.hover = true)}
        onPointerLeave={() => (hold.current.hover = false)}
        onFocus={(e) => (hold.current.focus = e.target.matches(":focus-visible"))}
        onBlur={() => (hold.current.focus = false)}
        onClickCapture={(e) => suppress.current && (e.preventDefault(), e.stopPropagation())}
      >
        <ul className="bz-track" ref={track} style={{ "--bz-i": n } as React.CSSProperties}>
          {Array.from({ length: copies }, (_, copy) => copy).flatMap((copy) => data.items.map((b, k) => card(b, k, copy)))}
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
