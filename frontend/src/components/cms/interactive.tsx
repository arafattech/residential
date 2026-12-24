"use client";

import { useEffect, useRef, useState } from "react";
import { Pic } from "@/components/Pic";
import { Rich } from "./blocks";
import type { CmsBlock, Member } from "@/lib/cms";

type Of<T extends CmsBlock["type"]> = Extract<CmsBlock, { type: T }>["data"];

const ArrowL = () => (
  <svg width="26" height="14" viewBox="0 0 26 14" fill="none" stroke="currentColor" strokeWidth="1.4" aria-hidden><path d="M26 7H1M7 1 1 7l6 6" /></svg>
);
const ArrowR = () => (
  <svg width="26" height="14" viewBox="0 0 26 14" fill="none" stroke="currentColor" strokeWidth="1.4" aria-hidden><path d="M0 7h25M19 1l6 6-6 6" /></svg>
);

/** "Foundation": long text that opens with READ MORE (the full text is always in the HTML). */
export function Story({ data }: { data: Of<"story"> }) {
  const [open, setOpen] = useState(false);
  return (
    <section className="cs">
      {data.title && <h2 className="cs-title">{data.title}</h2>}
      <div className="cs-grid">
        <div className="cs-media">
          <div className="cs-block" aria-hidden />
          {data.image && (
            <div className="cs-img">
              <Pic img={data.image} cover sizes="(min-width:1024px) 38vw, 90vw" />
            </div>
          )}
        </div>
        <div className="cs-body">
          <div className="cs-text" data-open={open} id="story-text">
            <Rich html={data.text} className="rt--feature" />
          </div>
          <button type="button" className="link-btn" aria-expanded={open} aria-controls="story-text" onClick={() => setOpen(!open)}>
            {open ? "READ LESS –" : "READ MORE +"}
          </button>
        </div>
      </div>
    </section>
  );
}

export function Values({ data }: { data: Of<"values"> }) {
  const [open, setOpen] = useState(0);
  return (
    <section className="cvl">
      {data.title && <h2 className="spaced cvl-title">{data.title}</h2>}
      <div className="cvl-grid">
        <div className="cvl-left">
          {data.image && (
            <div className="cvl-img">
              <Pic img={data.image} cover sizes="(min-width:1024px) 40vw, 90vw" />
            </div>
          )}
          <Rich html={data.text} />
        </div>
        <ul className="cvl-list">
          {data.items.map((it, i) => (
            <li key={i} data-open={open === i}>
              <button type="button" aria-expanded={open === i} aria-controls={`val-${i}`} onClick={() => setOpen(open === i ? -1 : i)}>
                <span>{it.title}</span>
                <span className="cvl-icon" aria-hidden>{open === i ? "−" : "+"}</span>
              </button>
              <div id={`val-${i}`} className="cvl-text" hidden={open !== i}>
                <Rich html={it.text} />
              </div>
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}

export function Cards({ data }: { data: Of<"cards"> }) {
  const [open, setOpen] = useState<number | null>(null);
  const small = data.columns === 4;
  return (
    <section className={small ? "ccd ccd--4" : "ccd"}>
      <ul>
        {data.items.map((c, i) => (
          <li key={i} data-open={open === i}>
            {c.image && <Pic img={c.image} alt="" cover sizes={small ? "(min-width:1024px) 22vw, 45vw" : "(min-width:1024px) 30vw, 90vw"} />}
            {c.badge && <span className="ccd-badge">{c.badge}</span>}
            <span className="ccd-bar">{c.title}</span>
            {c.text && (
              <button type="button" className="ccd-plus" aria-expanded={open === i} aria-label={`${open === i ? "Hide" : "Show"} details: ${c.title}`} onClick={() => setOpen(open === i ? null : i)}>
                {open === i ? "−" : "+"}
              </button>
            )}
            {c.text && (
              <div className="ccd-pop">
                <b>{c.title}</b>
                <Rich html={c.text} />
              </div>
            )}
          </li>
        ))}
      </ul>
    </section>
  );
}

export function Firsts({ data }: { data: Of<"firsts"> }) {
  const n = data.slides.length;
  const [i, setI] = useState(0);
  if (!n) return null;
  const go = (k: number) => setI(((k % n) + n) % n);
  return (
    <section className="cfs" aria-roledescription="carousel" aria-label={data.title || "Slider"}>
      {data.title && <h2 className="cfs-title">{data.title}</h2>}
      <div className="cfs-stage">
        <ul className="cfs-track" style={{ ["--i" as string]: i }}>
          {data.slides.map((s, k) => (
            <li key={k} data-active={k === i} onClick={() => k !== i && go(k)} aria-hidden={Math.abs(k - i) > 1}>
              <div className="cfs-head">
                <p className="cfs-headline">{s.headline}</p>
                <p className="cfs-place">{s.place}</p>
              </div>
              <div className="cfs-card">
                {s.image && <Pic img={s.image} cover sizes="(min-width:1024px) 24vw, 70vw" />}
                {s.left_image && (
                  <div className="cfs-left">
                    <Pic img={s.left_image} cover sizes="12vw" />
                  </div>
                )}
                {s.right_image && (
                  <div className="cfs-right">
                    <Pic img={s.right_image} cover sizes="12vw" />
                  </div>
                )}
                <span className="cfs-name">{s.name}</span>
              </div>
            </li>
          ))}
        </ul>
      </div>
      <div className="cfs-nav">
        <span>
          {i + 1} / {n}
        </span>
        <button type="button" onClick={() => go(i - 1)} aria-label="Previous"><ArrowL /></button>
        <button type="button" onClick={() => go(i + 1)} aria-label="Next"><ArrowR /></button>
      </div>
    </section>
  );
}

export function Testimonials({ data }: { data: Of<"testimonials"> }) {
  const n = data.items.length;
  const [i, setI] = useState(0);
  if (!n) return null;
  const go = (k: number) => setI(Math.min(n - 1, Math.max(0, k)));
  return (
    <section className="cts" aria-roledescription="carousel" aria-label="Testimonials">
      <ul className="cts-track" style={{ ["--i" as string]: i }}>
        {data.items.map((t, k) => (
          <li key={k} data-active={k === i} onClick={() => k !== i && go(k)} aria-hidden={k !== i}>
            <h3 className="cts-name">{t.name}</h3>
            <div className="cts-img">{t.image && <Pic img={t.image} alt={t.name} cover sizes="45vw" />}</div>
            <Rich html={t.quote} className="cts-quote" />
          </li>
        ))}
      </ul>
      <div className="cts-nav">
        <button type="button" onClick={() => go(i - 1)} disabled={i === 0} aria-label="Previous"><ArrowL /></button>
        <button type="button" onClick={() => go(i + 1)} disabled={i === n - 1} aria-label="Next"><ArrowR /></button>
      </div>
    </section>
  );
}

export function Tiles({ data }: { data: Of<"tiles"> }) {
  const [open, setOpen] = useState<number | null>(null);
  const cols = data.columns === 3 ? 3 : 4;
  return (
    <section className="ctl">
      {data.title && <h2 className="ctl-title">{data.title}</h2>}
      <ul className={`ctl-grid ctl-grid--${cols}`}>
        {data.items.map((t, i) => {
          const hasMore = !!t.text || t.links.length > 0;
          return (
            <li key={i} data-open={open === i}>
              {t.image && <Pic img={t.image} alt="" cover sizes="(min-width:1024px) 24vw, 80vw" />}
              <span className="ctl-bar">{t.title}</span>
              {hasMore && (
                <button type="button" className="ctl-plus" aria-expanded={open === i} aria-label={`${open === i ? "Hide" : "Show"} details: ${t.title}`} onClick={() => setOpen(open === i ? null : i)}>
                  {open === i ? "−" : "+"}
                </button>
              )}
              {hasMore && (
                <div className="ctl-pop">
                  <b>{t.title}</b>
                  <Rich html={t.text} />
                  {t.links.length > 0 && (
                    <ul>
                      {t.links.map((l) => (
                        <li key={l.label}>
                          <a href={l.url} target="_blank" rel="noopener noreferrer">
                            {l.label} <span aria-hidden>↗</span>
                          </a>
                        </li>
                      ))}
                    </ul>
                  )}
                </div>
              )}
            </li>
          );
        })}
      </ul>
    </section>
  );
}

/** Words light up one by one while the heading scrolls into view. Without JS all words are fully visible. */
export function AnimatedHeading({ data }: { data: Of<"heading"> }) {
  const ref = useRef<HTMLHeadingElement>(null);
  const lines = (data.text ?? "").split("\n").filter(Boolean);
  useEffect(() => {
    const el = ref.current;
    if (!el || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const words = Array.from(el.querySelectorAll<HTMLElement>("[data-w]"));
    el.dataset.armed = "true";
    let raf = 0;
    const update = () => {
      raf = 0;
      const r = el.getBoundingClientRect();
      const p = Math.min(1, Math.max(0, (window.innerHeight * 0.9 - r.top) / (window.innerHeight * 0.55)));
      const lit = Math.ceil(p * words.length);
      words.forEach((w, i) => w.toggleAttribute("data-lit", i < lit));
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
    <section className="cah">
      <h2 ref={ref}>
        {lines.map((line, li) => (
          <span className="cah-line" key={li}>
            {line.split(/(\*\*[^*]+\*\*)/g).flatMap((part, pi) => {
              const bold = part.startsWith("**");
              const text = bold ? part.slice(2, -2) : part;
              return text.split(/(\s+)/).map((w, wi) => (/^\s+$/.test(w) || w === "" ? w : <span key={`${pi}-${wi}`} data-w className={bold ? "b" : undefined}>{w}</span>));
            })}
          </span>
        ))}
      </h2>
    </section>
  );
}

function MemberDialog({ member, onClose }: { member: Member | null; onClose: () => void }) {
  const ref = useRef<HTMLDialogElement>(null);
  useEffect(() => {
    const d = ref.current;
    if (!d) return;
    if (member && !d.open) {
      d.showModal();
      document.documentElement.style.overflow = "hidden";
    }
    if (!member && d.open) d.close();
    return () => {
      document.documentElement.style.overflow = "";
    };
  }, [member]);
  return (
    <dialog ref={ref} className="tm-dialog" onClose={onClose} onClick={(e) => e.target === ref.current && onClose()} aria-label={member ? `${member.name} biography` : undefined}>
      {member && (
        <div className="tm-dialog-body">
          <div className="tm-dialog-text" data-lenis-prevent>
            <button type="button" className="tm-close" onClick={onClose} aria-label="Close">
              ×
            </button>
            <h2>{member.name}</h2>
            <p className="tm-role">{member.title}</p>
            <Rich html={member.bio} />
          </div>
          <div className="tm-dialog-photo">{member.image && <Pic img={member.image} alt={member.name} cover sizes="40vw" />}</div>
        </div>
      )}
    </dialog>
  );
}

const ENTITIES: Record<string, string> = { "&amp;": "&", "&lt;": "<", "&gt;": ">", "&quot;": '"', "&#39;": "'", "&apos;": "'", "&nbsp;": " " };
const firstWords = (html: string, max = 300) => {
  // the bio is HTML but this is shown as plain text, so the entities (&amp; ...) have to be turned back into characters
  const text = html.replace(/<[^>]+>/g, " ").replace(/&(?:amp|lt|gt|quot|apos|nbsp|#39);/g, (e) => ENTITIES[e]).replace(/\s+/g, " ").trim();
  return text.length > max ? `${text.slice(0, max).replace(/\s+\S*$/, "")}…` : text;
};

/** One leader's profile row: picture on one side, name, title, a few lines of the biography and the button on the other. */
function Profile({ m, right, onMore }: { m: Member; right: boolean; onMore: () => void }) {
  return (
    <div className={`tm-featured ${right ? "tm-featured--right" : ""}`}>
      <div className={`tm-featured-photo ${m.image?.width && m.image.height ? "" : "tm-featured-photo--fallback"}`}>
        {m.image && <Pic img={m.image} alt={m.name} sizes="(min-width:1024px) 30vw, 90vw" />}
      </div>
      <div className="tm-featured-text">
        <h3>{m.name}</h3>
        <p className="tm-role">{m.title}</p>
        <p className="tm-excerpt">{firstWords(m.bio)}</p>
        <button type="button" className="link-btn" onClick={onMore}>
          SHOW MORE +
        </button>
      </div>
    </div>
  );
}

export function Team({ data }: { data: Of<"team"> }) {
  const [active, setActive] = useState<Member | null>(null);
  const f = data.featured;
  // The board is a few people: each gets a profile row like the Managing Director's, the picture switching sides row by row
  // (left, right, left, ...). A big group (the senior team) stays a grid of small cards under its featured person.
  const rows = data.group === "board" ? data.members : [];
  const cards = data.group === "board" ? [] : data.members;
  const firstRight = Boolean(data.dimmed);
  return (
    <section className={`tm ${data.dimmed ? "tm--sand" : ""}`}>
      <h2 className="tm-title">{data.title}</h2>
      {f && <Profile m={f} right={firstRight} onMore={() => setActive(f)} />}
      {rows.map((m, i) => (
        <Profile key={m.id} m={m} right={firstRight === (i % 2 === 1)} onMore={() => setActive(m)} />
      ))}
      {cards.length > 0 && (
        <ul className="tm-grid">
          {cards.map((m) => (
            <li key={m.id}>
              <div className="tm-photo">{m.image && <Pic img={m.image} alt={m.name} cover sizes="(min-width:1024px) 30vw, 90vw" />}</div>
              <h3>{m.name}</h3>
              <p className="tm-role">{m.title}</p>
              <button type="button" className="link-btn" onClick={() => setActive(m)}>
                SHOW BIO +
              </button>
            </li>
          ))}
        </ul>
      )}
      <MemberDialog member={active} onClose={() => setActive(null)} />
    </section>
  );
}
