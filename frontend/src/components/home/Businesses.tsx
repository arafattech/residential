"use client";

import Image from "next/image";
import { useRef, useState } from "react";
import type { HomeBlock } from "@/lib/projects";

type Data = Extract<HomeBlock, { type: "businesses" }>["data"];

export function Businesses({ data }: { data: Data }) {
  const track = useRef<HTMLUListElement>(null);
  const [open, setOpen] = useState<number | null>(null);

  const scroll = (dir: 1 | -1) => {
    const el = track.current;
    if (!el?.children[0]) return;
    const w = (el.children[0] as HTMLElement).getBoundingClientRect().width + 20;
    el.scrollBy({ left: dir * w * 2, behavior: "smooth" });
  };

  return (
    <section className="bz">
      <h2 className="bz-title">{data.title || "Businesses"}</h2>
      <ul className="bz-track" ref={track}>
        {data.items.map((b, k) => {
          const isOpen = open === k;
          return (
            <li key={k} className="bz-card" data-open={isOpen}>
              {b.image && <Image src={b.image.url} alt="" fill sizes="(min-width:1024px) 22vw, 70vw" style={{ objectFit: "cover" }} />}
              <span className="bz-name">{b.name}</span>
              <button
                type="button"
                className="bz-plus"
                onClick={() => setOpen(isOpen ? null : k)}
                aria-expanded={isOpen}
                aria-controls={`bz-${k}`}
                aria-label={`${isOpen ? "Hide" : "Show"} ${b.name} companies`}
              >
                {isOpen ? "−" : "+"}
              </button>
              <div className="bz-pop" id={`bz-${k}`} hidden={!isOpen}>
                <ul>
                  {b.companies.map((c) => (
                    <li key={c.label}>
                      <a href={c.url} target="_blank" rel="noopener noreferrer">
                        {c.label}
                      </a>
                    </li>
                  ))}
                </ul>
              </div>
            </li>
          );
        })}
      </ul>
      <div className="bz-nav">
        <button type="button" onClick={() => scroll(-1)} aria-label="Previous">
          <svg width="26" height="14" viewBox="0 0 26 14" fill="none" stroke="currentColor" strokeWidth="1.4"><path d="M26 7H1M7 1 1 7l6 6" /></svg>
        </button>
        <button type="button" onClick={() => scroll(1)} aria-label="Next">
          <svg width="26" height="14" viewBox="0 0 26 14" fill="none" stroke="currentColor" strokeWidth="1.4"><path d="M0 7h25M19 1l6 6-6 6" /></svg>
        </button>
      </div>
    </section>
  );
}
