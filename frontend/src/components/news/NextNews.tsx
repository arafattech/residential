import Link from "next/link";
import { Pic } from "@/components/Pic";
import { Carousel } from "@/components/news/Carousel";
import { dateParts } from "@/lib/dates";
import type { NewsCard } from "@/lib/news";

/** "Next news & events" slider at the bottom of a news post: three cards at a time on wide screens. */
export function NextNews({ posts }: { posts: NewsCard[] }) {
  if (posts.length === 0) return null;
  return (
    <section className="nn" aria-label="Next news and events">
      <Carousel
        label="Next news and events"
        arrows="head"
        heading={<h2 className="nn-title">Next News &amp; Events</h2>}
        steps={[
          { min: 0, per: 1, gap: 20 },
          { min: 1024, per: 2, gap: 30 },
          { min: 1440, per: 3, gap: 40 },
        ]}
        items={posts.map((p) => {
          const d = dateParts(p.date);
          return (
            <Link key={p.slug} href={`/news-events/${p.slug}`} className="ns-card" draggable={false}>
              <div className="ns-media">
                <div className="ns-img">{p.image && <Pic img={p.image} alt="" cover sizes="(min-width:1440px) 27vw, (min-width:1024px) 45vw, 92vw" />}</div>
                <svg className="ns-plus" width="40" height="40" viewBox="0 0 40 40" fill="none" aria-hidden>
                  <circle cx="20" cy="20" r="19.5" stroke="currentColor" />
                  <path d="M20 14.5v11M14.5 20h11" stroke="currentColor" />
                </svg>
              </div>
              <div className="ns-dates">
                <span className="ns-day ns-day--fill" aria-hidden>{d.day}</span>
                <span className="ns-day ns-day--line" aria-hidden>{d.day}</span>
                <time className="ns-month" dateTime={p.date ?? undefined}>{d.month}</time>
              </div>
              <h3 lang={/[ঀ-৿]/.test(p.title) ? "bn" : undefined}>{p.title}</h3>
            </Link>
          );
        })}
      />
    </section>
  );
}
