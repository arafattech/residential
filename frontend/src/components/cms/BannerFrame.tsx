"use client";

import { useEffect, useRef } from "react";
import { Pic } from "@/components/Pic";
import type { Img } from "@/lib/projects";

/** Banner picture: framed (7% cut off each side) at the top, opens to full width over the first 250px of scroll. */
export function BannerFrame({ img }: { img: Img }) {
  const ref = useRef<HTMLDivElement>(null);
  useEffect(() => {
    const el = ref.current;
    if (!el) return;
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
      el.style.clipPath = "inset(0 0)";
      return;
    }
    let raf = 0;
    const update = () => {
      raf = 0;
      const k = Math.min(1, Math.max(0, window.scrollY / 250));
      el.style.clipPath = `inset(0 ${(7 * (1 - k)).toFixed(2)}%)`;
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
    <div className="cb-img" ref={ref}>
      <Pic img={img} alt="" cover priority sizes="100vw" />
    </div>
  );
}
