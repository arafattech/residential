"use client";

import { useEffect, useRef, useState, type CSSProperties, type ReactNode } from "react";

const Arrow = ({ dir }: { dir: "prev" | "next" }) =>
  dir === "prev" ? (
    <svg width="48" height="48" viewBox="0 0 48 48" fill="none" aria-hidden>
      <path d="M20.7566 30L15 24M15 24L20.7566 18M15 24L33 24" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" />
      <circle cx="24" cy="24" r="23.75" stroke="currentColor" strokeWidth="0.5" />
    </svg>
  ) : (
    <svg width="48" height="48" viewBox="0 0 48 48" fill="none" aria-hidden>
      <path d="M27.2434 18L33 24M33 24L27.2434 30M33 24L15 24" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" />
      <circle cx="24" cy="24" r="23.75" stroke="currentColor" strokeWidth="0.5" />
    </svg>
  );

/**
 * One picture at a time that slides sideways, goes round and round (like the original's Swiper with loop).
 * Moves by itself every 5 s (2 s slide) until the visitor uses it. "n / N" counter and round arrows sit in `.ls-nav`.
 */
export function LoopSlider({ items, label, className = "", style }: { items: ReactNode[]; label: string; className?: string; style?: CSSProperties }) {
  const n = items.length;
  const root = useRef<HTMLDivElement>(null);
  const [pos, setPos] = useState(n); // middle copy
  const [anim, setAnim] = useState(false);
  const [auto, setAuto] = useState(true);
  const [onScreen, setOnScreen] = useState(false);
  const start = useRef<number | null>(null);
  const busy = useRef(false);

  useEffect(() => {
    const el = root.current;
    if (!el) return;
    const io = new IntersectionObserver(([e]) => setOnScreen(e.isIntersecting));
    io.observe(el);
    return () => io.disconnect();
  }, []);

  const go = (d: 1 | -1, byUser: boolean) => {
    if (busy.current) return;
    if (byUser) setAuto(false);
    const calm = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    busy.current = !calm;
    setAnim(!calm);
    setPos((p) => (calm ? ((((p + d) % n) + n) % n) + n : p + d));
  };

  useEffect(() => {
    if (!auto || !onScreen || n < 2) return;
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const t = setTimeout(() => go(1, false), 5000);
    return () => clearTimeout(t);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [auto, onScreen, pos, n]);

  const settle = (e: React.TransitionEvent) => {
    if (e.target !== e.currentTarget || e.propertyName !== "transform") return;
    busy.current = false;
    setPos((p) => {
      if (p >= n && p < 2 * n) return p;
      setAnim(false);
      return ((p % n) + n) % n + n;
    });
  };

  const cur = ((pos % n) + n) % n;
  const copies = [0, 1, 2].flatMap((c) => items.map((it, k) => ({ it, k, c })));

  return (
    <div
      ref={root}
      className={`ls ${className}`}
      style={style}
      role="region"
      aria-roledescription="carousel"
      aria-label={label}
      onPointerDown={(e) => (start.current = e.clientX)}
      onPointerUp={(e) => {
        const s = start.current;
        start.current = null;
        if (s !== null && Math.abs(e.clientX - s) > 50) go(e.clientX < s ? 1 : -1, true);
      }}
    >
      <div className="ls-view">
        <ul className="ls-track" data-anim={anim} style={{ ["--ls-i" as string]: pos }} onTransitionEnd={settle}>
          {copies.map(({ it, k, c }) => {
            const real = c === 1;
            return (
              <li key={`${c}-${k}`} className="ls-slide" aria-hidden={!real || undefined} inert={!real || undefined} aria-roledescription="slide" aria-label={`${k + 1} of ${n}`}>
                {it}
              </li>
            );
          })}
        </ul>
      </div>
      {n > 1 && (
        <div className="ls-nav">
          <span className="ls-count" aria-live="off">
            {cur + 1} / {n}
          </span>
          <button type="button" onClick={() => go(-1, true)} aria-label="Previous"><Arrow dir="prev" /></button>
          <button type="button" onClick={() => go(1, true)} aria-label="Next"><Arrow dir="next" /></button>
        </div>
      )}
    </div>
  );
}
