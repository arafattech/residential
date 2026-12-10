"use client";

import Image from "next/image";
import { useEffect, useRef, useState } from "react";
import type { HomeBlock } from "@/lib/projects";

type Data = Extract<HomeBlock, { type: "stats" }>["data"];

/** Every letter has its own fade-in point (fixed per letter) so the line "types itself in" at random while scrolling. */
function rnd(i: number) {
  const x = Math.sin(i * 127.1 + 311.7) * 43758.5453;
  return x - Math.floor(x);
}

function Heading({ text }: { text: string }) {
  let n = 0;
  const plain = text.replace(/\*\*/g, "").replace(/\n/g, " ");
  return (
    <h2 className="hs-heading" aria-label={plain}>
      {text.split("\n").map((line, i) => (
        <span key={i} className="hs-line" aria-hidden>
          {line.split(/(\*\*[^*]+\*\*)/g).map((part, k) => {
            const bold = part.startsWith("**");
            const words = (bold ? part.slice(2, -2) : part).split(/(\s+)/);
            const inner = words.map((w, j) =>
              /^\s+$/.test(w) || w === "" ? (
                w
              ) : (
                <span key={j} className="hs-word">
                  {[...w].map((ch) => (
                    <span key={n} className="hs-ch" data-r={rnd(n++).toFixed(3)}>
                      {ch}
                    </span>
                  ))}
                </span>
              ),
            );
            return bold ? <b key={k}>{inner}</b> : <span key={k}>{inner}</span>;
          })}
        </span>
      ))}
    </h2>
  );
}

function Counter({ value, prefix = "", suffix = "", run }: { value: number; prefix?: string; suffix?: string; run: boolean }) {
  const [shown, setShown] = useState(0);
  useEffect(() => {
    if (!run) return;
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
      // set on the next frame so no state is set synchronously inside the effect
      const id = requestAnimationFrame(() => setShown(value));
      return () => cancelAnimationFrame(id);
    }
    const start = performance.now();
    let raf = 0;
    const tick = (now: number) => {
      const t = Math.min(1, (now - start) / 2000);
      setShown(Math.round(value * (1 - Math.pow(1 - t, 3))));
      if (t < 1) raf = requestAnimationFrame(tick);
    };
    raf = requestAnimationFrame(tick);
    return () => cancelAnimationFrame(raf);
  }, [run, value]);
  // the final value is in the server HTML (and for crawlers); the animation only runs once visible
  return (
    <strong>
      {prefix}
      {run ? shown : value}
      {suffix}
    </strong>
  );
}

export function HomeStats({ data }: { data: Data }) {
  const ref = useRef<HTMLElement>(null);
  const imgRef = useRef<HTMLDivElement>(null);
  const [run, setRun] = useState(false);

  // the building image rises into place while the section scrolls past (same range as the original site)
  useEffect(() => {
    const sec = ref.current;
    const box = imgRef.current;
    if (!sec || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const head = sec.querySelector<HTMLElement>(".hs-heading");
    const chars = head ? Array.from(head.querySelectorAll<HTMLElement>(".hs-ch")) : [];
    let raf = 0;
    const update = () => {
      raf = 0;
      const vh = window.innerHeight;
      const top = sec.getBoundingClientRect().top;
      const p = Math.min(1, Math.max(0, (0.608 * vh - top) / (0.948 * vh)));
      box?.style.setProperty("--hs-p", (1 - p).toFixed(4));
      if (head) {
        const q = Math.min(1, Math.max(0, (0.95 * vh - head.getBoundingClientRect().top) / (0.55 * vh)));
        for (const c of chars) {
          const st = Number(c.dataset.r) * 0.6;
          c.style.opacity = String(0.02 + 0.98 * Math.min(1, Math.max(0, (q - st) / 0.4)));
        }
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

  useEffect(() => {
    const el = ref.current;
    if (!el) return;
    const io = new IntersectionObserver(
      ([e]) => {
        if (e.isIntersecting) {
          setRun(true);
          io.disconnect();
        }
      },
      { threshold: 0.25 },
    );
    io.observe(el);
    return () => io.disconnect();
  }, []);

  const left = data.items.filter((_, i) => i % 2 === 0);
  const right = data.items.filter((_, i) => i % 2 === 1);
  const col = (items: typeof left) => (
    <ul className="hs-col">
      {items.map((s) => (
        <li key={s.label}>
          <Counter value={s.value} prefix={s.prefix} suffix={s.suffix} run={run} />
          <span>{s.label}</span>
        </li>
      ))}
    </ul>
  );

  return (
    <section className="hs" ref={ref}>
      {data.heading && <Heading text={data.heading} />}
      <div className="hs-grid">
        {col(left)}
        {data.image && (
          <div className="hs-img" ref={imgRef}>
            <Image src={data.image.url} alt="" width={data.image.width ?? 650} height={data.image.height ?? 994} sizes="(min-width:1024px) 40vw, 80vw" quality={90} />
          </div>
        )}
        {col(right)}
      </div>
    </section>
  );
}
