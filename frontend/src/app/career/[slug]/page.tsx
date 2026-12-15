import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { JsonLd } from "@/components/seo/JsonLd";
import { ApplyForm } from "@/components/career/ApplyForm";
import { getLayout } from "@/lib/api";
import { getJob, getJobSlugs } from "@/lib/jobs";
import { breadcrumbLd, pageMeta, SITE_URL } from "@/lib/seo";

export async function generateStaticParams() {
  const slugs = (await getJobSlugs()) ?? [];
  // a dynamic route needs at least one entry to prerender; the page itself checks the job exists
  return slugs.length ? slugs.map((s) => ({ slug: s.slug })) : [{ slug: "none" }];
}

export async function generateMetadata({ params }: PageProps<"/career/[slug]">): Promise<Metadata> {
  const { slug } = await params;
  const job = await getJob(slug);
  if (!job) return { title: "Job not found", robots: { index: false } };
  return pageMeta({ title: job.seo.title, description: job.seo.description, path: `/career/${job.slug}` });
}

const fmtDate = (iso: string) => new Date(iso).toLocaleDateString("en-GB", { day: "numeric", month: "long", year: "numeric", timeZone: "UTC" });

async function Content({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const job = await getJob(slug);
  if (!job) notFound();
  const { site } = await getLayout();
  const ld = [
    breadcrumbLd([
      { name: "Career", path: "/career" },
      { name: job.position, path: `/career/${job.slug}` },
    ]),
    {
    "@type": "JobPosting",
    title: job.position,
    description: job.description,
    datePosted: job.published_at ?? undefined,
    validThrough: job.deadline ?? undefined,
    employmentType: job.type?.toLowerCase().includes("contract") ? "CONTRACTOR" : "FULL_TIME",
    hiringOrganization: { "@type": "Organization", name: site.site_name, sameAs: SITE_URL },
    jobLocation: { "@type": "Place", address: { "@type": "PostalAddress", addressLocality: job.location || "Dhaka", addressCountry: "BD" } },
    directApply: true,
    },
  ];
  const meta = [job.department?.name, job.type, job.level, job.location].filter(Boolean);

  return (
    <article className="jd">
      <JsonLd data={ld} />
      <Link href="/career" className="nd-back">
        <svg width="7" height="11" viewBox="0 0 7 11" fill="none" stroke="currentColor" aria-hidden><path d="M6 1 1.5 5.5 6 10" /></svg> All openings
      </Link>
      <h1>{job.position}</h1>
      <p className="jd-meta">{meta.join("  ·  ")}</p>
      {job.deadline && <p className="jd-deadline">Apply by {fmtDate(job.deadline)}</p>}
      <div className="jd-body rt" dangerouslySetInnerHTML={{ __html: job.description }} />
      <section className="jd-apply" id="apply">
        <h2>Apply for this job</h2>
        <ApplyForm job={job.slug} />
      </section>
    </article>
  );
}

export default function JobPage({ params }: PageProps<"/career/[slug]">) {
  return (
    <Suspense fallback={<div className="page-fallback" aria-busy />}>
      <Content params={params} />
    </Suspense>
  );
}
