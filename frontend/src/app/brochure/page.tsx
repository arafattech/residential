import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { getLayout } from "@/lib/api";
import { pageMeta } from "@/lib/seo";

export async function generateMetadata(): Promise<Metadata> {
  const { brochure, site } = await getLayout();
  const label = brochure?.label ?? "Brochure";
  return pageMeta({ title: label, description: `Read or download the ${label.toLowerCase()} of ${site.site_name}.`, path: "/brochure" });
}

/** The PDF uploaded in Admin > Site settings > Brochure: read here, or download. Without a PDF the address is a 404. */
async function Viewer() {
  const { brochure } = await getLayout();
  if (!brochure) notFound();

  return (
    <section className="bro">
      <div className="bro-bar">
        <h1 className="bro-title">{brochure.label}</h1>
        <div className="bro-actions">
          <a className="bro-btn" href={brochure.url} target="_blank" rel="noopener noreferrer">
            Open in new tab
          </a>
          <a className="bro-btn bro-btn--solid" href={brochure.download_url} download>
            Download PDF
          </a>
        </div>
      </div>
      {/* the browser's own PDF reader; where it cannot show a PDF inside a page (many phones) the buttons above and this note are the way in */}
      <object className="bro-frame" data={`${brochure.url}#view=FitH`} type="application/pdf" aria-label={brochure.label}>
        <p className="bro-fallback">
          This device cannot show the PDF on the page. <a href={brochure.url} target="_blank" rel="noopener noreferrer">Open it</a> or <a href={brochure.download_url}>download it</a>.
        </p>
      </object>
    </section>
  );
}

export default function BrochurePage() {
  return (
    <Suspense fallback={<div className="page-fallback" aria-busy />}>
      <Viewer />
    </Suspense>
  );
}
