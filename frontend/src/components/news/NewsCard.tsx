import Link from "next/link";
import { Pic } from "@/components/Pic";
import { dateParts } from "@/lib/dates";
import type { NewsCard as Card } from "@/lib/news";

export function NewsCard({ post, priority = false }: { post: Card; priority?: boolean }) {
  const d = dateParts(post.date);
  return (
    <article className="nc">
      <Link href={`/news-events/${post.slug}`} className="nc-link">
        <div className="nc-img">{post.image && <Pic img={post.image} alt="" cover priority={priority} sizes="(min-width:1024px) 30vw, (min-width:640px) 45vw, 92vw" />}</div>
        <div className="nc-body">
          <div className="nc-date">
            <span className="nc-day" aria-hidden>{d.day}</span>
            <time dateTime={post.date ?? undefined}>{d.month}</time>
            <span className="nc-tag">{post.kind === "event" ? "Event" : post.kind === "blog" ? "Blog" : "News"}</span>
          </div>
          <h2 lang={/[ঀ-৿]/.test(post.title) ? "bn" : undefined}>{post.title}</h2>
        </div>
      </Link>
    </article>
  );
}
