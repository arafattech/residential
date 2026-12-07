import Link from "next/link";
import { Pic } from "@/components/Pic";
import { dateParts } from "@/lib/dates";
import type { NewsCard as Card } from "@/lib/news";

/** One card on the News & Events list: picture with a dark film, big date number half over the picture, month, tag, title. */
export function NewsCard({ post, priority = false }: { post: Card; priority?: boolean }) {
  const d = dateParts(post.date);
  return (
    <article className="nc">
      <Link href={`/news-events/${post.slug}`} className="ns-card ns-card--list">
        <div className="ns-media">
          <div className="ns-img">{post.image && <Pic img={post.image} alt="" cover priority={priority} sizes="(min-width:1024px) 27vw, (min-width:640px) 45vw, 92vw" />}</div>
        </div>
        <div className="ns-dates">
          <span className="ns-day ns-day--fill" aria-hidden>{d.day}</span>
          <span className="ns-day ns-day--line" aria-hidden>{d.day}</span>
          <time className="ns-month" dateTime={post.date ?? undefined}>{d.month}</time>
          <span className="ns-tag">{post.kind === "event" ? "Event" : post.kind === "blog" ? "Blog" : "News"}</span>
        </div>
        <h2 lang={/[\u0980-\u09FF]/.test(post.title) ? "bn" : undefined}>{post.title}</h2>
      </Link>
    </article>
  );
}
