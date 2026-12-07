"use client";

import { useEffect, useRef } from "react";

/**
 * The long line of words sits across the top edge of the video: dark letters behind the picture, a thin white
 * outline copy in front of it. It slides left while the page scrolls (not on a timer), like the original.
 */
export function HomeMarquee({ words }: { words: string[] }) {
  const root = useRef<HTMLDivElement>(null);
  const text = words.join(" . ");

  useEffect(() => {
    const el = root.current;
    if (!el || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const host = el.parentElement;
    if (!host) return;
    let raf = 0;
    const update = () => {
      raf = 0;
      const top = host.getBoundingClientRect().top;
      // starts at the left edge when the video is about to enter, moves 0.525px for each px of scroll
      el.style.setProperty("--mq-x", `${(0.525 * (top - (window.innerHeight + 97))).toFixed(1)}px`);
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

  return (
    <div className="hm-marquee" ref={root} role="group" aria-label={words.join(", ")}>
      <div className="hm-line hm-line--fill" aria-hidden>
        {text}
      </div>
      <div className="hm-line hm-line--outline" aria-hidden>
        {text}
      </div>
    </div>
  );
}
