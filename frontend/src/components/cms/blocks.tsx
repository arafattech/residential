import { Pic } from "@/components/Pic";
import { Reveal } from "@/components/Reveal";
import { BannerFrame } from "./BannerFrame";
import type { CmsBlock } from "@/lib/cms";

type Of<T extends CmsBlock["type"]> = Extract<CmsBlock, { type: T }>["data"];

/** Rich text from the admin (already cleaned by the API). */
export function Rich({ html, className = "" }: { html?: string; className?: string }) {
  if (!html) return null;
  return <div className={`rt ${className}`} dangerouslySetInnerHTML={{ __html: html }} />;
}

export function Banner({ data }: { data: Of<"banner"> }) {
  return (
    <section className="cb">
      <h1 className="cb-title">{data.title}</h1>
      {data.image && <BannerFrame img={data.image} />}
    </section>
  );
}

export function Columns({ data }: { data: Of<"columns"> }) {
  return (
    <section className="cc cc--sand">
      <Reveal>
        {data.title && <h2 className="cc-title">{data.title}</h2>}
        <div className="cc-cols">
          <Rich html={data.left} />
          <Rich html={data.right} />
        </div>
      </Reveal>
    </section>
  );
}

export function LogoRationale({ data }: { data: Of<"logo_rationale"> }) {
  return (
    <section className="cl">
      {data.image && (
        <Reveal className="cl-img">
          <Pic img={data.image} sizes="(min-width:1024px) 30vw, 70vw" />
        </Reveal>
      )}
      <Reveal className="cl-text" delay={100}>
        <Rich html={data.text} />
      </Reveal>
    </section>
  );
}

export function VisionMission({ data }: { data: Of<"vision_mission"> }) {
  return (
    <section className="cv">
      {data.items.map((it, i) => (
        <Reveal className="cv-item" key={i} delay={i * 120}>
          <h2 className="spaced">{it.title}</h2>
          <Rich html={it.text} />
          {it.image && (
            <div className="cv-img">
              <Pic img={it.image} cover sizes="(min-width:1024px) 40vw, 90vw" />
            </div>
          )}
        </Reveal>
      ))}
    </section>
  );
}

export function Intro({ data }: { data: Of<"intro"> }) {
  return (
    <section className="ci">
      <Reveal>
        {data.title && <h2>{data.title}</h2>}
        <Rich html={data.text} />
      </Reveal>
    </section>
  );
}

export function Statement({ data }: { data: Of<"statement"> }) {
  if (!data.text) return null;
  return (
    <section className="ci ci--statement">
      <Reveal>
        <Rich html={data.text} />
        {data.cta_label && data.cta_url && (
          <a href={data.cta_url} className="ci-cta">
            <svg width="22" height="22" viewBox="0 0 22 22" fill="none" stroke="currentColor" aria-hidden><circle cx="11" cy="11" r="10.5" /><path d="M8.5 6.5 13 11l-4.5 4.5" /></svg>
            {data.cta_label}
          </a>
        )}
      </Reveal>
    </section>
  );
}

export function RichText({ data }: { data: Of<"richtext"> }) {
  return (
    <section className="cr">
      <Rich html={data.text} />
    </section>
  );
}

export function GridText({ data }: { data: Of<"grid_text"> }) {
  return (
    <section className="cg">
      <div className="cg-grid">
        {data.images.slice(0, 5).map((img, i) => (
          <Reveal className={`cg-i cg-i${i}`} key={i} delay={i * 80}>
            <Pic img={img} cover={i !== 0} sizes="(min-width:1024px) 22vw, 45vw" />
          </Reveal>
        ))}
      </div>
      <Reveal className="cg-text" delay={120}>
        <Rich html={data.text} className="rt--feature" />
      </Reveal>
    </section>
  );
}

export function TextImage({ data }: { data: Of<"text_image"> }) {
  return (
    <section className={`ct ${data.image_right === false ? "ct--left" : ""}`}>
      <Reveal className="ct-text">
        <Rich html={data.text} className="rt--feature" />
      </Reveal>
      {data.image && (
        <Reveal className="ct-img" delay={100}>
          <Pic img={data.image} cover sizes="(min-width:1024px) 40vw, 90vw" />
        </Reveal>
      )}
    </section>
  );
}

export function TextFloat({ data }: { data: Of<"text_float"> }) {
  return (
    <section className="cf">
      <Reveal className="cf-text">
        <Rich html={data.text} className="rt--feature" />
      </Reveal>
      <div className="cf-media">
        {data.image && (
          <Reveal className="cf-main">
            <Pic img={data.image} cover sizes="(min-width:1024px) 45vw, 90vw" />
          </Reveal>
        )}
        {data.floating_image && (
          <Reveal className="cf-float" delay={150}>
            <Pic img={data.floating_image} cover sizes="(min-width:1024px) 25vw, 60vw" />
          </Reveal>
        )}
      </div>
    </section>
  );
}

export function FullImage({ data }: { data: Of<"full_image"> }) {
  if (!data.image) return null;
  return (
    <section className="cfi">
      <Pic img={data.image} alt={data.title ?? ""} cover sizes="100vw" />
      {data.title && <h2>{data.title}</h2>}
    </section>
  );
}

export function Logos({ data }: { data: Of<"logos"> }) {
  return (
    <section className="cw">
      <Reveal className="cw-head">
        {data.title && <h2>{data.title}</h2>}
        <Rich html={data.text} />
      </Reveal>
      <ul className="cw-grid">
        {data.images.map((img, i) => (
          <li key={i}>
            <Pic img={img} alt={img.alt || "Client logo"} sizes="(min-width:1024px) 14vw, 30vw" />
          </li>
        ))}
      </ul>
    </section>
  );
}

