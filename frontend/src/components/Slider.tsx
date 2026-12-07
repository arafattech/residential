"use client";

import { useCallback, useEffect, useRef, useState, type ReactNode } from "react";

/**
 * Scroll-snap slider with arrow buttons (and an "n / N" counter when `counter` is set).
 * Works with touch swipe/trackpad natively; arrows scroll by one slide.
 */
export function Slider({
  children,
  className = "",
  counter = false,
  label = "Slider",
  arrows = "below",
}: {
  children: ReactNode[];
  className?: string;
  counter?: boolean;
  label?: string;
  arrows?: "below" | "overlay";
}) {
  const track = useRef<HTMLUListElement>(null);
  const [index, setIndex] = useState(0);
  const total = children.length;

  const onScroll = useCallback(() => {
    const el = track.current;
    if (!el || !el.children.length) return;
    const first = el.children[0] as HTMLElement;
    const step = first.getBoundingClientRect().width + parseFloat(getComputedStyle(el).columnGap || "0");
    setIndex(Math.min(total - 1, Math.round(el.scrollLeft / step)));
  }, [total]);

  useEffect(() => {
    onScroll();
  }, [onScroll]);

  const go = (dir: 1 | -1) => {
    const el = track.current;
    if (!el) return;
    const first = el.children[0] as HTMLElement;
    const step = first.getBoundingClientRect().width + parseFloat(getComputedStyle(el).columnGap || "0");
    el.scrollBy({ left: dir * step, behavior: "smooth" });
  };

  return (
    <div className={`slider ${className}`} role="region" aria-roledescription="carousel" aria-label={label}>
      <ul className="slider-track" ref={track} onScroll={onScroll}>
        {children.map((child, i) => (
          <li key={i} className="slider-slide" aria-label={`${i + 1} of ${total}`}>
            {child}
          </li>
        ))}
      </ul>
      {total > 1 && (
        <div className={`slider-controls ${arrows}`}>
          {counter && (
            <span className="slider-counter">
              {index + 1} / {total}
            </span>
          )}
          <button type="button" className="slider-arrow" onClick={() => go(-1)} aria-label="Previous" disabled={index === 0}>
            <svg width="26" height="14" viewBox="0 0 26 14" fill="none" stroke="currentColor" strokeWidth="1.5"><path d="M26 7H1M7 1 1 7l6 6" /></svg>
          </button>
          <button type="button" className="slider-arrow" onClick={() => go(1)} aria-label="Next" disabled={index >= total - 1}>
            <svg width="26" height="14" viewBox="0 0 26 14" fill="none" stroke="currentColor" strokeWidth="1.5"><path d="M0 7h25M19 1l6 6-6 6" /></svg>
          </button>
        </div>
      )}
    </div>
  );
}
