import type { Metadata } from "next";
import Link from "next/link";
import { Suspense } from "react";
import { Banner } from "@/components/cms/blocks";
import { DepartmentFilter } from "@/components/career/DepartmentFilter";
import { getPage } from "@/lib/cms";
import { getJobs } from "@/lib/jobs";
import { pageMeta } from "@/lib/seo";

export async function generateMetadata(): Promise<Metadata> {
  const page = await getPage("career");
  return pageMeta({ title: page?.seo.title || "Careers", description: page?.seo.description || "Current job openings at Shanta Holdings.", path: "/career", image: page?.seo.image });
}

async function Top() {
  const page = await getPage("career");
  const banner = page?.blocks.find((b) => b.type === "banner");
  return banner && banner.type === "banner" ? <Banner data={banner.data} /> : <h1 className="cj-title">Current Openings</h1>;
}

const fmtDate = (iso: string) => new Date(iso).toLocaleDateString("en-GB", { day: "numeric", month: "short", year: "numeric", timeZone: "UTC" });

async function Openings({ searchParams }: { searchParams: PageProps<"/career">["searchParams"] }) {
  const sp = await searchParams;
  const raw = Array.isArray(sp.department) ? sp.department[0] : sp.department;
  const department = /^[a-z0-9-]{1,120}$/i.test(raw ?? "") ? (raw as string) : "";
  const { departments, data } = await getJobs(department);

  return (
    <section className="cj">
      <DepartmentFilter departments={departments} current={department} />
      {data.length === 0 ? (
        <p className="cj-empty">No Jobs Available</p>
      ) : (
        <ul className="cj-list">
          {data.map((j) => (
            <li key={j.slug}>
              <Link href={`/career/${j.slug}`}>
                <div>
                  <h2>{j.position}</h2>
                  <p>{[j.department?.name, j.type, j.level, j.location].filter(Boolean).join("  ·  ")}</p>
                </div>
                <div className="cj-side">
                  {j.deadline && <span>Apply by {fmtDate(j.deadline)}</span>}
                  <span className="cj-go">View and apply →</span>
                </div>
              </Link>
            </li>
          ))}
        </ul>
      )}
    </section>
  );
}

export default function CareerPage({ searchParams }: PageProps<"/career">) {
  return (
    <>
      <Suspense fallback={<div className="page-fallback" aria-busy />}>
        <Top />
      </Suspense>
      <Suspense fallback={<div className="cj-skeleton" />}>
        <Openings searchParams={searchParams} />
      </Suspense>
    </>
  );
}
