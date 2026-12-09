/**
 * The long line of words across the top edge of the video: dark letters behind the picture, a thin white
 * outline copy in front of it. It runs left by itself, one lap every 50 seconds (a CSS animation, see home.css),
 * so it keeps moving while nobody scrolls.
 */
export function HomeMarquee({ words }: { words: string[] }) {
  const text = words.join(" . ");
  return (
    <div className="hm-marquee" role="group" aria-label={words.join(", ")}>
      <div className="hm-line hm-line--fill" aria-hidden>
        {text}
      </div>
      <div className="hm-line hm-line--outline" aria-hidden>
        {text}
      </div>
    </div>
  );
}
