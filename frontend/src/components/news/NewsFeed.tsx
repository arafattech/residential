"use client";

import { useEffect, useRef, useState } from "react";
import type { NewsCard as Card, NewsList } from "@/lib/news";
import { NewsCard } from "./NewsCard";

/** Cards after the first page load as you scroll. The first page is already in the server HTML. */
export function NewsFeed({ kind, first, lastPage }: { kind: "news" | "event" | ""; first: Card[]; lastPage: number }) {
  const [items, setItems] = useState(first);
  const [page, setPage] = useState(1);
  const [busy, setBusy] = useState(false);
  const [failed, setFailed] = useState(false);
  const sentinel = useRef<HTMLDivElement>(null);
  const done = page >= lastPage;

  useEffect(() => {
    const el = sentinel.current;
    if (!el || done || failed) return;
    const io = new IntersectionObserver(
      async ([entry]) => {
        if (!entry.isIntersecting || busy) return;
        setBusy(true);
        try {
          const res = await fetch(`/api/news?kind=${kind}&page=${page + 1}`);
          if (!res.ok) throw new Error();
          const json = (await res.json()) as NewsList;
          setItems((cur) => [...cur, ...json.data.filter((n) => !cur.some((c) => c.slug === n.slug))]);
          setPage(page + 1);
        } catch {
          setFailed(true);
        } finally {
          setBusy(false);
        }
      },
      { rootMargin: "400px 0px" },
    );
    io.observe(el);
    return () => io.disconnect();
  }, [kind, page, busy, done, failed]);

  return (
    <>
      <div className="nl-grid">
        {items.map((p, i) => (
          <NewsCard key={p.slug} post={p} priority={i < 3} />
        ))}
      </div>
      {items.length === 0 && <p className="nl-empty">Nothing here yet.</p>}
      {!done && (
        <div ref={sentinel} className="nl-more" aria-live="polite">
          {failed ? (
            <button type="button" className="link-btn" onClick={() => setFailed(false)}>
              Could not load more. Try again
            </button>
          ) : (
            <span className="loader-img loader-img--lg" role="status" aria-label="Loading more" />
          )}
        </div>
      )}
    </>
  );
}
