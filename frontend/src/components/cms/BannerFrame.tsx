"use client";

import { useEffect, useRef } from "react";
import { ImageGate } from "@/components/ImageGate";
import { Pic } from "@/components/Pic";
import type { Img } from "@/lib/projects";

/** How far the picture has opened (0 = framed, 1 = full width) for a given scroll, copied from the original (eased, starts after ~50px). */
const OPEN: [number, number][] = [[0, 0], [50, 0], [75, 0.039], [100, 0.194], [125, 0.337], [150, 0.465], [200, 0.679], [250, 0.84], [350, 0.995], [400, 1]];

function open(y: number) {
  if (y >= 400) return 1;
  for (let i = 1; i < OPEN.length; i++) {
    const [y1, p1] = OPEN[i];
    if (y <= y1) {
      const [y0, p0] = OPEN[i - 1];
      return p0 + ((p1 - p0) * (y - y0)) / (y1 - y0);
    }
  }
  return 1;
}

/**
 * Top of the About pages, like the original: a big capital title half on, half off the picture.
 * The title is drawn twice: the solid copy sits BEHIND the picture, a thin white outline copy sits IN FRONT of it,
 * so the part of the title over the picture shows as an outline.
 * On arrival the picture opens from the middle to both sides; while scrolling the title lifts away faster than
 * the page and the picture opens from 7% side cuts to the full width.
 */
export function BannerHero({ title, img }: { title: string; img: Img | null }) {
  const wrap = useRef<HTMLDivElement>(null);
  useEffect(() => {
    const el = wrap.current;
    if (!el || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    let raf = 0;
    const update = () => {
      raf = 0;
      const y = Math.max(0, window.scrollY);
      const k = Math.min(1, y / 150);
      el.style.setProperty("--cb-up", `${(200 * (1 - (1 - k) * (1 - k))).toFixed(1)}px`);
      el.style.setProperty("--cb-cut", `${(7 * (1 - open(y))).toFixed(3)}%`);
    };
    const onScroll = () => {
      if (!raf) raf = requestAnimationFrame(update);
    };
    update();
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => {
      window.removeEventListener("scroll", onScroll);
      if (raf) cancelAnimationFrame(raf);
    };
  }, []);

  return (
    <div className="cb-wrap" ref={wrap}>
      <ImageGate />
      <h1 className="cb-title cb-title--fill">{title}</h1>
      {img && (
        <div className="cb-img">
          <Pic img={img} alt="" cover priority sizes="100vw" />
        </div>
      )}
      <div className="cb-title cb-title--line" aria-hidden>
        {title}
      </div>
    </div>
  );
}
