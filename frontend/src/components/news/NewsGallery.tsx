import { Pic } from "@/components/Pic";
import { Carousel } from "@/components/news/Carousel";
import type { Img } from "@/lib/projects";

/** Row of photos under a news post: 3.5 pictures at a time, all the same shape, arrows underneath. */
export function NewsGallery({ images }: { images: Img[] }) {
  return (
    <Carousel
      className="nd-gallery"
      label="More photos"
      arrows="below"
      steps={[
        { min: 0, per: 1.4, gap: 16 },
        { min: 768, per: 2.2, gap: 20 },
        { min: 1024, per: 2.8, gap: 30 },
        { min: 1440, per: 3.5, gap: 40 },
      ]}
      items={images.map((img, i) => (
        <div className="nd-photo" key={i}>
          <Pic img={img} cover sizes="(min-width:1024px) 20vw, 60vw" />
        </div>
      ))}
    />
  );
}
