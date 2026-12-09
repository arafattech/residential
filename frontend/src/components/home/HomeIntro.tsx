import { HomeIntroMotion } from "@/components/home/HomeIntroMotion";
import { HomeMarquee } from "@/components/home/HomeMarquee";
import { LazyVideo } from "@/components/LazyVideo";
import { Pic } from "@/components/Pic";
import type { HomeBlock } from "@/lib/projects";

type Data = Extract<HomeBlock, { type: "intro" }>["data"];

export function HomeIntro({ data }: { data: Data }) {
  const words = data.marquee ?? [];
  const hasVideo = !!(data.video_url || data.vimeo_id);
  return (
    <>
      <HomeIntroMotion />
      <section className="hi">
        {data.image && (
          <div className="hi-clip">
            <div className="hi-img">
              <Pic img={data.image} cover sizes="(min-width:1024px) 22vw, 60vw" />
            </div>
          </div>
        )}
        {data.text && (
          <div className="hi-text">
            <p>{data.text}</p>
          </div>
        )}
      </section>
      {(words.length > 0 || hasVideo) && (
        <section className={hasVideo ? "hm" : "hm hm--bare"}>
          <div className="hm-area">
            {words.length > 0 && <HomeMarquee words={words} />}
            {hasVideo && (
              <div className="hm-video">
                <LazyVideo src={data.video_url} vimeo={data.vimeo_id} sound />
              </div>
            )}
          </div>
        </section>
      )}
    </>
  );
}
