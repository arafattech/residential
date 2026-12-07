"use client";

import { useRef } from "react";
import { Pic } from "@/components/Pic";
import type { Img } from "@/lib/projects";

const ArrowL = () => (
  <svg width="18" height="12" viewBox="0 0 26 14" fill="none" stroke="currentColor" strokeWidth="1.6" aria-hidden><path d="M26 7H1M7 1 1 7l6 6" /></svg>
);
const ArrowR = () => (
  <svg width="18" height="12" viewBox="0 0 26 14" fill="none" stroke="currentColor" strokeWidth="1.6" aria-hidden><path d="M0 7h25M19 1l6 6-6 6" /></svg>
);

/** Row of photos under a news post, scrolls sideways with the arrow buttons (or swipe). */
export function NewsGallery({ images }: { images: Img[] }) {
  const track = useRef<HTMLUListElement>(null);
  const go = (dir: 1 | -1) => track.current?.scrollBy({ left: dir * track.current.clientWidth * 0.7, behavior: "smooth" });
  return (
    <div className="nd-gallery" role="region" aria-roledescription="carousel" aria-label="More photos">
      <ul ref={track}>
        {images.map((img, i) => (
          <li key={i} style={{ aspectRatio: img.width && img.height ? `${img.width} / ${img.height}` : "3 / 2" }}>
            <Pic img={img} cover sizes="30vw" />
          </li>
        ))}
      </ul>
      <div className="nd-arrows">
        <button type="button" onClick={() => go(-1)} aria-label="Previous photos"><ArrowL /></button>
        <button type="button" onClick={() => go(1)} aria-label="Next photos"><ArrowR /></button>
      </div>
    </div>
  );
}
