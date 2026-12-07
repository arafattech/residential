"use client";

import { useRef, useState, type ReactNode } from "react";

const Arrow = ({ dir }: { dir: "prev" | "next" }) => (
  <svg width="64" height="65" viewBox="0 0 64 65" fill="none" aria-hidden>
    <path d={dir === "prev" ? "M27.6755 40.4922L20 32.502M20 32.502L27.6755 24.5119M20 32.502L44 32.502" : "M36.3245 24.5119L44 32.502M44 32.502L36.3245 40.4922M44 32.502L20 32.502"} stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" />
    <ellipse cx="32" cy="32.5" rx="31.5" ry="31.46" stroke="currentColor" />
  </svg>
);

/** Full width picture slider where one picture replaces the next (no sliding), with round arrows over the picture. */
export function FadeSlider({ items, label }: { items: ReactNode[]; label: string }) {
  const n = items.length;
  const [cur, setCur] = useState(0);
  const start = useRef<number | null>(null);
  // only the shown picture and its two neighbours are loaded
  const near = (k: number) => Math.min((k - cur + n) % n, (cur - k + n) % n) <= 1;
  const go = (d: 1 | -1) => setCur((c) => (c + d + n) % n);
  return (
    <div
      className="fd"
      role="region"
      aria-roledescription="carousel"
      aria-label={label}
      onPointerDown={(e) => (start.current = e.clientX)}
      onPointerUp={(e) => {
        const s = start.current;
        start.current = null;
        if (s !== null && Math.abs(e.clientX - s) > 50) go(e.clientX < s ? 1 : -1);
      }}
    >
      <ul className="fd-list">
        {items.map((it, k) => (
          <li key={k} className="fd-slide" data-on={k === cur} aria-hidden={k !== cur} aria-roledescription="slide" aria-label={`${k + 1} of ${n}`}>
            {near(k) ? it : null}
          </li>
        ))}
      </ul>
      {n > 1 && (
        <>
          <button type="button" className="fd-btn fd-btn--prev" onClick={() => go(-1)} aria-label="Previous"><Arrow dir="prev" /></button>
          <button type="button" className="fd-btn fd-btn--next" onClick={() => go(1)} aria-label="Next"><Arrow dir="next" /></button>
        </>
      )}
    </div>
  );
}
