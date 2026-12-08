"use client";

import { useCallback, useEffect, useRef, useState, type ReactNode } from "react";

type Step = { min: number; per: number; gap: number };

const Plain = ({ dir }: { dir: "prev" | "next" }) => (
  <svg width="41" height="22" viewBox="0 0 41 22" fill="none" aria-hidden>
    <path d={dir === "prev" ? "M9.95473 21L1 11M1 11L9.95473 1M1 11L40 11" : "M31.0453 1L40 11M40 11L31.0453 21M40 11L1 11"} stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
  </svg>
);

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
 * Sideways slider like the original's Swiper rows: a few slides per view (the number depends on the screen width),
 * moves one slide at a time, arrows grey out at both ends, moves by itself every 5 s until the visitor touches it.
 * `arrows="head"` shows a heading row with the arrows on the right; "below" puts them under the slides.
 */
export function Carousel({
  items,
  steps,
  label,
  heading,
  arrows,
  nav = "circle",
  speed = 300,
  delay = 5000,
  className = "",
}: {
  items: ReactNode[];
  steps: Step[];
  label: string;
  heading?: ReactNode;
  arrows: "head" | "below";
  /** "circle" (48 px ring) or "plain" (bare 41 x 22 arrow) */
  nav?: "circle" | "plain";
  /** slide time in ms and time between automatic moves in ms */
  speed?: number;
  delay?: number;
  className?: string;
}) {
  const view = useRef<HTMLDivElement>(null);
  const [width, setWidth] = useState(0);
  const [vw, setVw] = useState(1440);
  const [i, setI] = useState(0);
  const [auto, setAuto] = useState(true);
  const [onScreen, setOnScreen] = useState(false);
  const drag = useRef<{ x: number; id: number; moved: boolean } | null>(null);

  const step = [...steps].sort((a, b) => b.min - a.min).find((s) => vw >= s.min) ?? steps[0];
  const slide = width > 0 ? (width - step.gap * (step.per - 1)) / step.per : 0;
  const stride = slide + step.gap;
  const max = Math.max(0, Math.ceil(items.length - step.per));
  const idx = Math.min(i, max);
  const shift = Math.min(idx * stride, Math.max(0, items.length * stride - step.gap - width));

  useEffect(() => {
    const el = view.current;
    if (!el) return;
    const measure = () => {
      setWidth(el.clientWidth);
      setVw(window.innerWidth);
    };
    measure();
    const ro = new ResizeObserver(measure);
    ro.observe(el);
    const io = new IntersectionObserver(([e]) => setOnScreen(e.isIntersecting));
    io.observe(el);
    return () => {
      ro.disconnect();
      io.disconnect();
    };
  }, []);

  const move = useCallback((d: 1 | -1, byUser: boolean) => {
    if (byUser) setAuto(false);
    setI((n) => Math.max(0, Math.min(n + d, max)));
  }, [max]);

  useEffect(() => {
    if (!auto || !onScreen || max === 0) return;
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const t = setTimeout(() => setI((n) => (n >= max ? 0 : n + 1)), delay);
    return () => clearTimeout(t);
  }, [auto, onScreen, max, idx, delay]);

  const onDown = (e: React.PointerEvent) => {
    if (e.pointerType === "mouse" && e.button !== 0) return;
    drag.current = { x: e.clientX, id: e.pointerId, moved: false };
  };
  const onMove = (e: React.PointerEvent) => {
    const d = drag.current;
    if (d && Math.abs(e.clientX - d.x) > 8) d.moved = true;
  };
  const onUp = (e: React.PointerEvent) => {
    const d = drag.current;
    drag.current = null;
    if (!d) return;
    const dx = e.clientX - d.x;
    if (Math.abs(dx) > 40) move(dx < 0 ? 1 : -1, true);
  };
  const onClickCapture = (e: React.MouseEvent) => {
    if (drag.current?.moved) {
      e.preventDefault();
      e.stopPropagation();
    }
  };

  const buttons = (
    <div className={`sl-nav sl-nav--${nav}`}>
      <button type="button" onClick={() => move(-1, true)} disabled={idx <= 0} aria-label="Previous">{nav === "plain" ? <Plain dir="prev" /> : <Arrow dir="prev" />}</button>
      <button type="button" onClick={() => move(1, true)} disabled={idx >= max} aria-label="Next">{nav === "plain" ? <Plain dir="next" /> : <Arrow dir="next" />}</button>
    </div>
  );

  return (
    <div className={`sl sl--${arrows} ${className}`} role="region" aria-roledescription="carousel" aria-label={label}>
      {arrows === "head" && (
        <div className="sl-head">
          {heading}
          {buttons}
        </div>
      )}
      <div
        ref={view}
        className="sl-view"
        onPointerDown={onDown}
        onPointerMove={onMove}
        onPointerUp={onUp}
        onPointerCancel={() => (drag.current = null)}
        onClickCapture={onClickCapture}
        onFocusCapture={() => setAuto(false)}
      >
        <ul className="sl-track" style={{ gap: step.gap, transform: `translateX(${-shift}px)`, transitionDuration: `${speed}ms` }}>
          {items.map((it, k) => (
            <li key={k} className="sl-slide" style={{ width: slide || undefined, flex: slide ? "none" : "0 0 30%" }} aria-roledescription="slide" aria-label={`${k + 1} of ${items.length}`}>
              {it}
            </li>
          ))}
        </ul>
      </div>
      {arrows === "below" && buttons}
    </div>
  );
}
