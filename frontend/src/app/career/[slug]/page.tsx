import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { ApplyForm } from "@/components/career/ApplyForm";
import { getJob, getJobSlugs } from "@/lib/jobs";

const SITE_URL = (process.env.NEXT_PUBLIC_SITE_URL ?? "http://localhost:3000").replace(/\/$/, "");

export async function generateStaticParams() {
  const slugs = (await getJobSlugs()) ?? [];
  // a dynamic route needs at least one entry to prerender; the page itself checks the job exists
  return slugs.length ? slugs.map((s) => ({ slug: s.slug })) : [{ slug: "none" }];
}

export async function generateMetadata({ params }: PageProps<"/career/[slug]">): Promise<Metadata> {
  const { slug } = await params;
  const job = await getJob(slug);
  if (!job) return { title: "Job not found", robots: { index: false } };
  return {
    title: job.seo.title,
    description: job.seo.description ?? undefined,
    alternates: { canonical: `/career/${job.slug}` },
  };
}

const fmtDate = (iso: string) => new Date(iso).toLocaleDateString("en-GB", { day: "numeric", month: "long", year: "numeric", timeZone: "UTC" });

async function Job({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const job = await getJob(slug);
  if (!job) notFound();
  const ld = {
    "@context": "https://schema.org",
    "@type": "JobPosting",
    title: job.position,
    description: job.description,
    datePosted: job.published_at ?? undefined,
    validThrough: job.deadline ?? undefined,
    employmentType: job.type?.toLowerCase().includes("contract") ? "CONTRACTOR" : "FULL_TIME",
    hiringOrganization: { "@type": "Organization", name: "Shanta Holdings", sameAs: SITE_URL },
    jobLocation: { "@type": "Place", address: { "@type": "PostalAddress", addressLocality: job.location || "Dhaka", addressCountry: "BD" } },
    directApply: true,
  };
  const meta = [job.department?.name, job.type, job.level, job.location].filter(Boolean);

  return (
    <article className="jd">
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(ld).replace(/</g, "\\u003c") }} />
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
    <Suspense fallback={<div className="cj-skeleton" />}>
      <Job params={params} />
    </Suspense>
  );
}
