"use client";

import Image from "next/image";
import { useEffect, useRef, useState } from "react";
import type { HomeBlock } from "@/lib/projects";

type Data = Extract<HomeBlock, { type: "stats" }>["data"];

function Heading({ text }: { text: string }) {
  return (
    <h2 className="hs-heading">
      {text.split("\n").map((line, i) => (
        <span key={i} className="hs-line">
          {line.split(/(\*\*[^*]+\*\*)/g).map((part, k) => (part.startsWith("**") ? <b key={k}>{part.slice(2, -2)}</b> : part))}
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
      {(run ? shown : value).toLocaleString("en-US")}
      {suffix}
    </strong>
  );
}

export function HomeStats({ data }: { data: Data }) {
  const ref = useRef<HTMLElement>(null);
  const [run, setRun] = useState(false);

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
          <div className="hs-img">
            <Image src={data.image.url} alt="" width={data.image.width ?? 650} height={data.image.height ?? 994} sizes="(min-width:1024px) 28vw, 70vw" />
          </div>
        )}
        {col(right)}
      </div>
    </section>
  );
}
