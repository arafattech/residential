"use client";

import { useEffect } from "react";

/**
 * Scroll movement of the intro block, measured on the original site:
 * - the small night picture floats up faster than the page once it passes the middle of the screen;
 * - the video (and the word line on its top edge) rises into place, slowing down as it arrives.
 * Written as CSS variables on the elements, so no React re-render happens while scrolling.
 */
export function HomeParallax() {
  useEffect(() => {
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const pic = document.querySelector<HTMLElement>(".hi-img");
    const block = document.querySelector<HTMLElement>(".hm");
    if (!pic && !block) return;
    let raf = 0;
    const update = () => {
      raf = 0;
      const vh = window.innerHeight;
      if (pic) {
        // the original measures from a box that sits 170px (0.092 of the width) above the picture
        const top = pic.getBoundingClientRect().top - (Number(pic.dataset.y) || 0) - 0.092 * window.innerWidth;
        const start = 0.386 * vh;
        let y = 0;
        if (top < start) y = -0.58 * (start - Math.max(top, 0)) - (top < 0 ? 0.45 * -top : 0);
        pic.dataset.y = String(y);
        pic.style.setProperty("--hi-y", `${y.toFixed(1)}px`);
      }
      if (block) {
        const d = block.getBoundingClientRect().top;
        const p = Math.min(1, Math.max(0, d / (0.96 * vh)));
        block.style.setProperty("--hm-y", `${(0.327 * vh * p * p).toFixed(1)}px`);
      }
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
  return null;
}
