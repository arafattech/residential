"use client";

import { useEffect } from "react";

const easeInOut = (t: number) => (t < 0.5 ? 2 * t * t : 1 - 2 * (1 - t) * (1 - t));
const easeOut = (t: number) => 1 - (1 - t) * (1 - t);
const clamp01 = (t: number) => Math.min(1, Math.max(0, t));
/** Seconds the movement takes to catch up with the scroll (about a quarter of a second, like the original). */
const TRAIL = 0.265;

type Value = { now: number; to: number }; // 0..1: what is on screen now / where the scroll says it should be
const value = (): Value => ({ now: 0, to: 0 });

/**
 * Scroll movement of the intro block, measured on the original site. Each part follows the scroll with a short trail.
 * The result is written as CSS variables (see home.css), so nothing re-renders while scrolling.
 * - paragraph (--e on .hi-text): fades in and rises from half its height, from the top of the page until its top edge
 *   is at 40% of the screen height;
 * - picture (--pe on .hi-img): floats up to 2.2 times its own height, from the moment its box comes to 80% of the screen
 *   height until the video block's bottom edge reaches the top of the screen;
 * - video block (--e and --q on .hm-area): fades in and rises from half its height (same rule as the paragraph), and the
 *   video grows from 80% to 100% of the block width from the moment its top edge enters the screen until its bottom
 *   edge leaves it (on phones it is full width from the start). With no video only the word line fades in.
 */
export function HomeIntroMotion() {
  useEffect(() => {
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const text = document.querySelector<HTMLElement>(".hi-text");
    const pic = document.querySelector<HTMLElement>(".hi-img");
    const area = document.querySelector<HTMLElement>(".hm-area");
    const section = area?.parentElement ?? null;
    if (!text && !pic && !area) return;
    const phone = window.matchMedia("(max-width: 576px)");
    const narrow = window.matchMedia("(max-width: 768px)");
    const hasVideo = !!area?.querySelector(".hm-video");

    const textFade = value();
    const picRise = value();
    const areaFade = value();
    const areaGrow = value();
    const all = [textFade, picRise, areaFade, areaGrow];
    let contentW = 0;
    let padBottom = 0;
    let raf = 0;
    let last = 0;
    let started = false;
    let written = "";

    const measure = () => {
      if (!area) return;
      const cs = getComputedStyle(area);
      contentW = area.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
      padBottom = parseFloat(cs.paddingBottom);
    };

    const aim = () => {
      const vh = window.innerHeight;
      const vw = window.innerWidth;
      const y = window.scrollY;
      // The section is not moved by the animation, so its top is the block's real place on the page. This is the video's
      // top edge; with no video the word line hangs on the top edge of the next block, which is where the video would
      // start, and the video height is made up so the timing stays the same.
      const edge = (section ? section.getBoundingClientRect().top + y : 0) + (hasVideo ? 0 : padBottom);
      const videoH = (contentW * (phone.matches ? 1 : 0.8) * 9) / 16; // before the video grows
      const blockH = videoH + padBottom;
      if (area) {
        const end = edge + blockH / 2 - 0.4 * vh; // the block starts half its own height lower
        areaFade.to = end > 0 ? clamp01(y / end) : 1;
        areaGrow.to = hasVideo && !phone.matches ? clamp01((y - edge + vh) / (vh + videoH)) : 1;
      }
      if (text) {
        const r = text.getBoundingClientRect(); // the paragraph inside moves, this box does not
        const end = r.top + y + r.height / 2 - 0.4 * vh;
        textFade.to = end > 0 ? clamp01(y / end) : 1;
      }
      if (pic) {
        const host = pic.offsetParent;
        const picTop = (host ? host.getBoundingClientRect().top : 0) + y + pic.offsetTop; // without its own movement
        const start = picTop - 0.0885 * vw - 0.8 * vh;
        const end = area ? edge + blockH : start + 1.8 * vh;
        picRise.to = narrow.matches ? 0 : clamp01((y - start) / Math.max(1, end - start));
      }
    };

    const write = () => {
      const s = [easeInOut(textFade.now), easeOut(picRise.now), easeInOut(areaFade.now), easeOut(areaGrow.now)].map((n) => n.toFixed(4));
      const sig = s.join(" ");
      if (sig === written) return;
      written = sig;
      text?.style.setProperty("--e", s[0]);
      pic?.style.setProperty("--pe", s[1]);
      area?.style.setProperty("--e", s[2]);
      area?.style.setProperty("--q", s[3]);
    };

    const frame = (now: number) => {
      raf = 0;
      aim();
      // the first call (page load, or a reload halfway down) goes straight to the right place
      const k = started ? 1 - Math.exp(-(last ? Math.min(0.1, (now - last) / 1000) : 1 / 60) / TRAIL) : 1;
      started = true;
      last = now;
      let moving = false;
      for (const v of all) {
        v.now += (v.to - v.now) * k;
        if (Math.abs(v.to - v.now) < 0.0005) v.now = v.to;
        else moving = true;
      }
      write();
      if (moving) raf = requestAnimationFrame(frame);
      else last = 0;
    };

    const wake = () => {
      if (!raf) raf = requestAnimationFrame(frame);
    };
    const onResize = () => {
      measure();
      wake();
    };

    measure();
    frame(performance.now());
    window.addEventListener("scroll", wake, { passive: true });
    window.addEventListener("resize", onResize);
    return () => {
      window.removeEventListener("scroll", wake);
      window.removeEventListener("resize", onResize);
      if (raf) cancelAnimationFrame(raf);
    };
  }, []);
  return null;
}
