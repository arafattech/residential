import { HomeParallax } from "@/components/home/HomeParallax";
import { HomeMarquee } from "@/components/home/HomeMarquee";
import { LazyVideo } from "@/components/LazyVideo";
import { Pic } from "@/components/Pic";
import { Reveal } from "@/components/Reveal";
import type { HomeBlock } from "@/lib/projects";

type Data = Extract<HomeBlock, { type: "intro" }>["data"];

export function HomeIntro({ data }: { data: Data }) {
  const words = data.marquee ?? [];
  const hasVideo = !!(data.video_url || data.vimeo_id);
  return (
    <>
      <HomeParallax />
      <section className="hi">
        {data.image && (
          <Reveal className="hi-img">
            <Pic img={data.image} cover sizes="(min-width:1024px) 22vw, 60vw" />
          </Reveal>
        )}
        {data.text && (
          <Reveal className="hi-text" delay={100}>
            <p>{data.text}</p>
          </Reveal>
        )}
      </section>
      {(words.length > 0 || hasVideo) && (
        <section className="hm">
          {words.length > 0 && <HomeMarquee words={words} />}
          {hasVideo && (
            <Reveal className="hm-video">
              <LazyVideo src={data.video_url} vimeo={data.vimeo_id} sound />
            </Reveal>
          )}
        </section>
      )}
    </>
  );
}
