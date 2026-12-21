import Link from "next/link";
import { HeroHeader } from "@/components/HeroHeader";
import { ImageGate } from "@/components/ImageGate";
import { Pic } from "@/components/Pic";
import { Reveal } from "@/components/Reveal";
import { Carousel } from "@/components/news/Carousel";
import { Slider } from "@/components/Slider";
import type { Pair, ProjectCardData, ProjectDetail, Section } from "@/lib/projects";
import { FadeSlider } from "./FadeSlider";
import { InquiryForm } from "./InquiryForm";
import { LoopSlider } from "./LoopSlider";

type Of<T extends Section["type"]> = Extract<Section, { type: T }>["data"];

const clean = (pairs?: Pair[]) => (pairs ?? []).filter((p) => p.title?.trim() && p.subtitle?.trim());

function ArrowDown() {
  return (
    <svg width="14" height="26" viewBox="0 0 14 26" fill="none" stroke="currentColor" strokeWidth="1.5" aria-hidden>
      <path d="M7 0v25M1 19l6 6 6-6" />
    </svg>
  );
}

// ---------------------------------------------------------------- hero

function Hero({ project, data }: { project: ProjectDetail; data: Of<"banner"> }) {
  const title = data.title || project.name;
  if (project.layout === "residential") {
    return (
      <section className="pd-hero pd-hero--residential">
        <ImageGate />
        <HeroHeader />
        <div className="pd-hero-text">
          <h1>{title}</h1>
          {data.brief && <p>{data.brief}</p>}
          <a href="#pd-start" className="pd-scroll" aria-label="Scroll down">
            <ArrowDown />
          </a>
        </div>
        <div className="pd-hero-art">
          {data.image && (
            <div className="pd-hero-main">
              <Pic img={data.image} alt={title} cover priority sizes="(min-width:1024px) 60vw, 100vw" />
            </div>
          )}
          {data.small_image && (
            <figure className="pd-hero-small">
              <div>
                <Pic img={data.small_image} cover sizes="20vw" />
              </div>
              {data.small_image_text && <figcaption>{data.small_image_text}</figcaption>}
            </figure>
          )}
          {data.floating_image && (
            <figure className="pd-hero-float">
              <div>
                <Pic img={data.floating_image} cover sizes="22vw" />
              </div>
              {data.floating_image_text && <figcaption>{data.floating_image_text}</figcaption>}
            </figure>
          )}
        </div>
      </section>
    );
  }
  return (
    <section className={`pd-hero pd-hero--${project.layout === "commercial" ? "commercial" : "platinum"}`}>
      <ImageGate />
      <HeroHeader />
      {data.image && <Pic img={data.image} alt={title} cover priority sizes="100vw" />}
      <div className="pd-hero-shade" />
      <div className="pd-hero-text">
        <h1>{title}</h1>
        {data.subtitle && <p>{data.subtitle}</p>}
      </div>
      <a href="#pd-start" className="pd-scroll" aria-label="Scroll down">
        <ArrowDown />
      </a>
    </section>
  );
}

// ---------------------------------------------------------------- overview

function Facts({ facts }: { facts: Pair[] }) {
  if (!facts.length) return null;
  return (
    <dl className="pd-facts">
      {facts.map((f, i) => (
        <div key={i}>
          <dt>{f.title}</dt>
          <dd>{f.subtitle}</dd>
        </div>
      ))}
    </dl>
  );
}

function Stats({ stats }: { stats: Pair[] }) {
  if (!stats.length) return null;
  return (
    <ul className="pd-stats">
      {stats.map((s, i) => (
        <li key={i}>
          <strong>{s.subtitle}</strong>
          <span>{s.title}</span>
        </li>
      ))}
    </ul>
  );
}

function StatusLine({ project }: { project: ProjectDetail }) {
  return (
    <div className="pd-meta">
      {project.status && (
        <p>
          <span>Status:</span> <b className="pd-status">{project.status.name}</b>
        </p>
      )}
      {project.address && (
        <p>
          <span>Address:</span> <b>{project.address}</b>
        </p>
      )}
    </div>
  );
}

function Overview({ project, data }: { project: ProjectDetail; data: Of<"overview"> }) {
  const facts = clean(data.facts);
  const stats = clean(data.stats);

  if (project.layout === "commercial") {
    const half = Math.ceil(facts.length / 2);
    return (
      <>
        <section className="pd-section pd-glance pd-glance--commercial" id="pd-start">
          <Reveal>
            <h2 className="pd-h2">{data.title || "At a Glance"}</h2>
          </Reveal>
          <div className="pd-glance-cols">
            <Facts facts={facts.slice(0, half)} />
            {data.image && (
              <div className="pd-glance-img">
                <Pic img={data.image} cover sizes="(min-width:1024px) 30vw, 80vw" />
              </div>
            )}
            <Facts facts={facts.slice(half)} />
          </div>
          <StatusLine project={project} />
          {data.text && <p className="pd-lead">{data.text}</p>}
        </section>
        <Stats stats={stats} />
      </>
    );
  }

  if (project.layout === "residential") {
    return (
      <>
        <section className="pd-section pd-overview" id="pd-start">
          <Reveal className="pd-overview-main">
            <h2 className="pd-h2">{data.title || "Overview"}</h2>
            <StatusLine project={project} />
            {data.text && <p className="pd-lead">{data.text}</p>}
          </Reveal>
          <Facts facts={facts} />
        </section>
        <Stats stats={stats} />
      </>
    );
  }

  // platinum
  return (
    <>
      <section className="pd-section pd-glance" id="pd-start">
        {data.image && (
          <Reveal className="pd-glance-img">
            <Pic img={data.image} cover sizes="(min-width:1024px) 38vw, 90vw" />
          </Reveal>
        )}
        <Reveal className="pd-glance-body" delay={120}>
          <h2 className="pd-h2">{data.title || "At a Glance"}</h2>
          <StatusLine project={project} />
          {data.text && <p className="pd-lead">{data.text}</p>}
          <Facts facts={facts} />
        </Reveal>
      </section>
      <Stats stats={stats} />
    </>
  );
}

// ---------------------------------------------------------------- amenities / gallery / etc.

function Amenities({ project, data }: { project: ProjectDetail; data: Of<"amenities"> }) {
  const items = (data.items ?? []).filter((i) => i.text?.trim());
  const slides = data.slider?.length ? data.slider : data.image ? [data.image] : [];
  const list = (
    <ul className={`pd-amenity-list ${project.layout === "platinum" ? "pd-amenity-list--platinum" : ""}`}>
      {items.map((it, i) => (
        <li key={i}>
          {it.svg ? <span className="pd-icon" dangerouslySetInnerHTML={{ __html: it.svg }} aria-hidden /> : <span className="pd-icon pd-icon--dot" aria-hidden />}
          <span>{it.text}</span>
        </li>
      ))}
    </ul>
  );
  if (project.layout === "platinum") {
    // Platinum: big outline-style heading over a wide photo slider, sage band behind the lower part, list below.
    return (
      <section className="pd-amenities pd-amenities--platinum">
        <div className="pd-ap-top">
          <h2 className="pd-ap-h">
            <span className="pd-ap-h-fill">{data.title || "Features & Amenities"}</span>
            <span className="pd-ap-h-line" aria-hidden>{data.title || "Features & Amenities"}</span>
          </h2>
          {slides.length > 1 ? (
            <LoopSlider
              className="pd-ap-ls"
              label="Amenities photos"
              items={slides.map((img, i) => (
                <div className="pd-ap-slide" key={i}>
                  <Pic img={img} cover sizes="(min-width:1024px) 52vw, 90vw" />
                </div>
              ))}
            />
          ) : slides[0] ? (
            <div className="pd-ap-slide pd-ap-slide--one">
              <Pic img={slides[0]} cover sizes="(min-width:1024px) 52vw, 90vw" />
            </div>
          ) : null}
        </div>
        {data.subtitle && <p className="pd-sub">{data.subtitle}</p>}
        <Reveal>{list}</Reveal>
      </section>
    );
  }
  return (
    <section className={`pd-amenities pd-amenities--${project.layout}`}>
      <div className="pd-amenities-media">
        {slides.length > 1 ? (
          <Slider counter label="Amenities photos">
            {slides.map((img, i) => (
              <div className="pd-amenity-slide" key={i}>
                <Pic img={img} cover sizes="(min-width:1024px) 45vw, 100vw" />
              </div>
            ))}
          </Slider>
        ) : slides[0] ? (
          <div className="pd-amenity-slide">
            <Pic img={slides[0]} cover sizes="(min-width:1024px) 45vw, 100vw" />
          </div>
        ) : null}
      </div>
      <Reveal className="pd-amenities-body">
        <h2 className="pd-h2">{data.title || "Features & Amenities"}</h2>
        {data.subtitle && <p className="pd-sub">{data.subtitle}</p>}
        {list}
      </Reveal>
    </section>
  );
}

function Gallery({ data, layout }: { data: Of<"gallery">; layout: string }) {
  const full = layout === "platinum";
  const images = data.images ?? [];
  if (!images.length) return null;
  if (full) {
    return (
      <section className="pd-section pd-gallery pd-gallery--full">
        <div className="pd-gf">
          <h2 className="pd-gf-h">
            <span className="pd-gf-fill">{data.title || "Gallery"}</span>
            <span className="pd-gf-line" aria-hidden>{data.title || "Gallery"}</span>
          </h2>
          <FadeSlider
            label="Gallery"
            items={images.map((img, i) => (
              <div className="pd-gallery-slide" key={i}>
                <Pic img={img} cover sizes="100vw" />
              </div>
            ))}
          />
        </div>
      </section>
    );
  }
  return (
    <section className="pd-section pd-gallery">
      <Reveal>
        <h2 className="pd-h2">{data.title || "Gallery"}</h2>
      </Reveal>
      <Slider counter arrows="below" label="Gallery">
        {images.map((img, i) => (
          <div className="pd-gallery-slide" key={i}>
            <Pic img={img} cover sizes="(min-width:1024px) 55vw, 90vw" />
          </div>
        ))}
      </Slider>
    </section>
  );
}

function youtubeId(url: string): string | null {
  const m = url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/))([\w-]{11})/);
  return m ? m[1] : null;
}

function Video({ data }: { data: Of<"video"> }) {
  const items = (data.items ?? []).filter((v) => youtubeId(v.url));
  if (!items.length) return null;
  return (
    <section className="pd-section pd-video">
      {items.map((v, i) => (
        <div className="pd-video-frame" key={i}>
          <iframe
            src={`https://www.youtube-nocookie.com/embed/${youtubeId(v.url)}`}
            title="Project video"
            loading="lazy"
            allow="accelerometer; encrypted-media; picture-in-picture; fullscreen"
            allowFullScreen
          />
        </div>
      ))}
      {data.button_url && (
        <a className="btn-outline" href={data.button_url} target="_blank" rel="noopener noreferrer">
          {data.button_label || "Read More"}
        </a>
      )}
    </section>
  );
}

function Vr({ data }: { data: Of<"vr"> }) {
  if (!data.button_url) return null;
  return (
    <section className="pd-section pd-vr">
      {data.image && <div className="pd-vr-img"><Pic img={data.image} cover sizes="100vw" /></div>}
      <h2 className="pd-h2">{data.title || "Virtual Tour"}</h2>
      <a className="btn-outline" href={data.button_url} target="_blank" rel="noopener noreferrer">
        {data.button_label || "Start Tour"}
      </a>
    </section>
  );
}

function Location({ project, data }: { project: ProjectDetail; data: Of<"location"> }) {
  return (
    <section className="pd-section pd-location">
      <Reveal>
        <h2 className="pd-h2">{data.title || "Project Location"}</h2>
        {data.subtitle && <p className="pd-sub">{data.subtitle}</p>}
      </Reveal>
      <div className="pd-map">
        {data.image && <Pic img={data.image} alt={`Map of the area around ${project.name}`} cover sizes="(min-width:1024px) 60vw, 100vw" />}
        <div className="pd-pin">
          <svg width="30" height="40" viewBox="0 0 30 40" aria-hidden><path d="M15 0C6.7 0 0 6.6 0 14.8 0 26 15 40 15 40s15-14 15-25.2C30 6.6 23.3 0 15 0Zm0 20a5.4 5.4 0 1 1 0-10.8A5.4 5.4 0 0 1 15 20Z" fill="currentColor" /></svg>
          <span>{data.name || project.name}</span>
        </div>
      </div>
      {data.button_url && (
        <a className="btn-outline" href={data.button_url} target="_blank" rel="noopener noreferrer">
          {data.button_label || "View on Map"}
        </a>
      )}
    </section>
  );
}

function Contact({ project, data, pageUrl }: { project: ProjectDetail; data: Of<"contact_form">; pageUrl: string }) {
  return (
    <section className="pd-contact" id="interested">
      <Reveal className="pd-contact-inner">
        <h2 className="pd-h2 pd-h2--caps">{data.title || "Interested?"}</h2>
        {data.subtitle && <p className="pd-sub">{data.subtitle}</p>}
        <InquiryForm project={project.slug} pageUrl={pageUrl} />
      </Reveal>
    </section>
  );
}

function TextStrip({ data }: { data: Of<"text_block"> }) {
  if (!data.text?.trim()) return null;
  return (
    <section className="pd-strip" aria-label="Highlight">
      <p>{data.text}</p>
    </section>
  );
}

function Related({ items }: { items: ProjectCardData[] }) {
  if (!items.length) return null;
  return (
    <section className="pd-section pd-related">
      <Reveal>
        <h2 className="pd-h2">Explore More Projects</h2>
      </Reveal>
      <Carousel
        className="pd-related-slider"
        label="More projects"
        arrows="below"
        nav="plain"
        speed={1000}
        delay={10000}
        steps={[
          { min: 0, per: 1.15, gap: 20 },
          { min: 768, per: 2, gap: 24 },
          { min: 1024, per: 3, gap: 30 },
        ]}
        items={items.map((p) => (
          <Link href={`/projects/${p.slug}`} className="pd-related-card" key={p.slug} draggable={false} data-cursor="View Project">
            {p.image && <Pic img={p.image} alt={p.name} cover sizes="(min-width:1024px) 30vw, 80vw" />}
            <span className="pd-related-text">
              <b>{p.name}</b>
              <small>{p.address}</small>
            </span>
          </Link>
        ))}
      />
    </section>
  );
}

// ---------------------------------------------------------------- page

export function ProjectPage({ project, pageUrl }: { project: ProjectDetail; pageUrl: string }) {
  const layout = ["platinum", "residential", "commercial"].includes(project.layout) ? project.layout : "platinum";
  const p = { ...project, layout };
  // A project that has no "Hero banner" or "At a glance" section yet (just created in the admin) still gets a
  // proper top: the name, the card picture, the area, the status and the description.
  const hasHero = project.sections.some((s) => s.type === "banner");
  const hasOverview = project.sections.some((s) => s.type === "overview");
  const plain = (project.description ?? "").replace(/<[^>]*>/g, " ").replace(/&nbsp;/g, " ").replace(/\s+/g, " ").trim();
  return (
    <article className={`pd pd--${layout}`}>
      {!hasHero && <Hero project={p} data={{ title: project.name, subtitle: project.location?.name, brief: project.location?.name, image: project.thumbnail ?? undefined }} />}
      {!hasHero && !hasOverview && <Overview project={p} data={{ title: "At A Glance", text: plain || undefined }} />}
      {project.sections.map((s) => {
        switch (s.type) {
          case "banner":
            return <Hero key={s.id} project={{ ...project, layout }} data={s.data} />;
          case "overview":
            return <Overview key={s.id} project={{ ...project, layout }} data={s.data} />;
          case "text_block":
            return <TextStrip key={s.id} data={s.data} />;
          case "amenities":
            return <Amenities key={s.id} project={{ ...project, layout }} data={s.data} />;
          case "gallery":
            return <Gallery key={s.id} data={s.data} layout={layout} />;
          case "video":
            return <Video key={s.id} data={s.data} />;
          case "vr":
            return <Vr key={s.id} data={s.data} />;
          case "location":
            return <Location key={s.id} project={project} data={s.data} />;
          case "contact_form":
            return <Contact key={s.id} project={project} data={s.data} pageUrl={pageUrl} />;
          default:
            return null;
        }
      })}
      <Related items={project.related} />
    </article>
  );
}
