"use client";

import Image from "next/image";
import { useEffect, useRef, useState } from "react";
import type { Img } from "@/lib/projects";

const N_STRIPS = 36;
const HOLD_MS = 5600;
const FLIP_MS = 1500;

const ease = (t: number) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const clamp = (v: number) => Math.min(1, Math.max(0, v));

/** Optimised copy of a slide for the canvas (the originals are 3 to 4 MB). */
const sized = (url: string) => `/_next/image?url=${encodeURIComponent(url)}&w=1920&q=75`;

/**
 * Home hero: a huge thin headline and a framed picture that widens to full width as the page scrolls.
 * Slides change on a timer with a vertical-slice wipe drawn on a canvas.
 * The first slide is plain HTML (fast first paint, crawlers); the canvas fades in over it.
 */
export function HomeHero({ title, slides }: { title: string; slides: Img[] }) {
  const frame = useRef<HTMLDivElement>(null);
  const canvas = useRef<HTMLCanvasElement>(null);
  const [ready, setReady] = useState(false);
  const [current, setCurrent] = useState(0);

  // widen the frame while scrolling
  useEffect(() => {
    const el = frame.current;
    if (!el || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    let raf = 0;
    const update = () => {
      raf = 0;
      const p = clamp(window.scrollY / (window.innerHeight * 0.3));
      el.style.setProperty("--p", p.toFixed(3));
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

  // slide engine
  useEffect(() => {
    const cv = canvas.current;
    const host = frame.current;
    if (!cv || !host || slides.length === 0) return;
    const ctx = cv.getContext("2d");
    if (!ctx) return;
    const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    const images: (HTMLImageElement | null)[] = slides.map(() => null);
    const loading: (Promise<HTMLImageElement> | null)[] = slides.map(() => null);
    const load = (i: number) => {
      loading[i] ??= new Promise<HTMLImageElement>((resolve, reject) => {
        const img = new window.Image();
        img.onload = () => {
          images[i] = img;
          resolve(img);
        };
        img.onerror = reject;
        img.src = sized(slides[i].url);
      });
      return loading[i]!;
    };

    let W = 0;
    let H = 0;
    let shown = 0;
    let busy = false;
    let visible = true;
    let disposed = false;

    const resize = () => {
      const dpr = Math.min(window.devicePixelRatio || 1, 1.5);
      W = Math.round(host.clientWidth * dpr);
      H = Math.round(host.clientHeight * dpr);
      cv.width = W;
      cv.height = H;
    };

    const strip = (img: HTMLImageElement, x0: number, x1: number, dy: number) => {
      const s = Math.max(W / img.naturalWidth, H / img.naturalHeight);
      const ox = (W - img.naturalWidth * s) / 2;
      const oy = (H - img.naturalHeight * s) / 2;
      ctx.drawImage(img, (x0 - ox) / s, (0 - oy) / s, (x1 - x0) / s, H / s, x0, dy, x1 - x0, H);
    };

    const still = (i: number) => {
      const img = images[i];
      if (!img) return;
      ctx.clearRect(0, 0, W, H);
      strip(img, 0, W, 0);
    };

    const flip = (from: number, to: number) =>
      new Promise<void>((resolve) => {
        const a = images[from];
        const b = images[to];
        if (!a || !b) return resolve();
        const start = performance.now();
        const tick = (now: number) => {
          const t = clamp((now - start) / FLIP_MS);
          ctx.clearRect(0, 0, W, H);
          for (let i = 0; i < N_STRIPS; i++) {
            const x0 = Math.floor((i * W) / N_STRIPS);
            const x1 = Math.ceil(((i + 1) * W) / N_STRIPS) + 1;
            const wave = Math.sin(i * 0.9) * 0.07;
            const e = ease(clamp((t - (i / N_STRIPS) * 0.4 - wave * 0.5) / 0.6));
            strip(a, x0, x1, -e * H * (1 + wave));
            strip(b, x0, x1, (1 - e) * H * (1 - wave));
          }
          if (t < 1) requestAnimationFrame(tick);
          else resolve();
        };
        requestAnimationFrame(tick);
      });

    const advance = async () => {
      if (busy || disposed || !visible || document.hidden || slides.length < 2) return;
      busy = true;
      const next = (shown + 1) % slides.length;
      try {
        await load(next);
        await flip(shown, next);
        shown = next;
        still(shown);
        setCurrent(shown);
        load((shown + 1) % slides.length).catch(() => {});
      } catch {
        /* image failed: stay on the current slide */
      }
      busy = false;
    };

    resize();
    load(0)
      .then(() => {
        if (disposed) return;
        still(0);
        setReady(true);
        if (slides.length > 1) load(1).catch(() => {});
      })
      .catch(() => {});

    const onResize = () => {
      resize();
      still(shown);
    };
    window.addEventListener("resize", onResize);
    const io = new IntersectionObserver(([e]) => (visible = e.isIntersecting), { threshold: 0.05 });
    io.observe(host);
    const timer = reduced ? 0 : window.setInterval(advance, HOLD_MS);

    return () => {
      disposed = true;
      window.removeEventListener("resize", onResize);
      io.disconnect();
      if (timer) clearInterval(timer);
    };
  }, [slides]);

  const first = slides[0];
  return (
    <section className="hh" aria-label="Featured imagery">
      <h1 className="hh-title">{title}</h1>
      <div className="hh-frame" ref={frame}>
        {first && <Image src={first.url} alt={first.alt || title} fill priority sizes="100vw" className="hh-first" />}
        <canvas ref={canvas} className="hh-canvas" data-ready={ready} aria-hidden />
        <ul className="sr-only-text">
          {slides.map((s, i) => (
            <li key={i}>{s.alt}</li>
          ))}
        </ul>
        <span className="sr-only-text" aria-live="polite">{`Slide ${current + 1} of ${slides.length}`}</span>
      </div>
    </section>
  );
}
