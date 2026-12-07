import Link from "next/link";
import { Pic } from "@/components/Pic";
import { Reveal } from "@/components/Reveal";
import { getLayout } from "@/lib/api";
import type { CmsBlock } from "@/lib/cms";
import { getForm } from "@/lib/forms";
import { DynamicForm } from "./DynamicForm";
import { FindUsMap } from "./FindUsMap";

type Of<T extends CmsBlock["type"]> = Extract<CmsBlock, { type: T }>["data"];

const tel = (s: string) => `tel:${s.replace(/[^\d+]/g, "")}`;

export function ContactHero({ data }: { data: Of<"contact_hero"> }) {
  return (
    <section className="ch">
      <div className="ch-in">
        <h1 className="ch-title">{data.title}</h1>
        <ul className="ch-links">
          {data.links.map((l) => (
            <li key={l.url}>
              <Link href={l.url} className="ch-link">
                <b>{l.title}</b>
                <i aria-hidden>
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.4"><path d="M6 18 18 6M8 6h10v10" /></svg>
                </i>
                <span>{l.brief}</span>
              </Link>
            </li>
          ))}
        </ul>
        {data.image && (
          <div className="ch-img">
            <Pic img={data.image} cover priority sizes="(max-width: 900px) 100vw, 55vw" />
          </div>
        )}
      </div>
    </section>
  );
}

export async function FormSection({ data }: { data: Of<"form"> }) {
  const [form, layout] = await Promise.all([getForm(data.form), data.show_details ? getLayout() : null]);
  if (!form) return null;
  const c = layout?.contact;
  return (
    <section className={`fs fs--${form.style}`} id={`form-${form.key}`}>
      <Reveal>
        <div className={`fs-in ${c && form.style === "underline" ? "fs-in--side" : ""}`}>
          <div className="fs-main">
            <h2 className="fs-title">{data.title}</h2>
            <DynamicForm form={form} />
          </div>
          {c && form.style === "underline" && (
            <dl className="fs-details">
              {c.hotline && (
                <div>
                  <dt>Hotline:</dt>
                  <dd><a href={tel(c.hotline)}>{c.hotline}</a></dd>
                </div>
              )}
              {c.sales_phone && (
                <div>
                  <dt>Sales:</dt>
                  <dd><a href={tel(c.sales_phone)}>{c.sales_phone}</a></dd>
                </div>
              )}
              {c.email && (
                <div>
                  <dt>Email:</dt>
                  <dd><a href={`mailto:${c.email}`}>{c.email}</a></dd>
                </div>
              )}
            </dl>
          )}
        </div>
      </Reveal>
    </section>
  );
}

export function FindUs({ data }: { data: Of<"map"> }) {
  if (!Number.isFinite(data.lat) || !Number.isFinite(data.lng)) return null;
  return (
    <section className="fu">
      <h2 className="fu-title">{data.title}</h2>
      <div className="fu-wrap">
        <FindUsMap lat={data.lat} lng={data.lng} label={data.title} />
      </div>
    </section>
  );
}
