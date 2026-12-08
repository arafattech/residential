import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { JsonLd } from "@/components/seo/JsonLd";
import { getLayout } from "@/lib/api";
import { breadcrumbLd, pageMeta, SITE_URL } from "@/lib/seo";
import { CmsPage } from "@/components/cms/CmsPage";
import { getPage, getPagePaths } from "@/lib/cms";

/**
 * Every page that is built from admin blocks (About Shanta pages, Privacy ...), found by its path.
 * Pages whose content is not converted yet (built in later phases) still show a "coming soon" stand-in (noindex).
 */
export async function generateStaticParams() {
  const paths = await getPagePaths();
  // a catch-all needs at least one entry to prerender; the stand-in covers the rest at request time
  return paths.length ? paths.map((p) => ({ slug: p.path.split("/") })) : [{ slug: ["about-us", "our-story"] }];
}

export async function generateMetadata({ params }: PageProps<"/[...slug]">): Promise<Metadata> {
  const { slug } = await params;
  const page = await getPage(slug.join("/"));
  if (!page) return { title: "Page not found", robots: { index: false, follow: false } };
  return pageMeta({ title: page.seo.title, description: page.seo.description, path: `/${page.path}`, image: page.seo.image });
}

/** Real 404 status for wrong addresses comes from src/proxy.ts; notFound() here is the safety net. */
async function Content({ params }: { params: Promise<{ slug: string[] }> }) {
  const { slug } = await params;
  const page = await getPage(slug.join("/"));
  if (!page) notFound();

  const crumbs: { name: string; path: string }[] = [];
  const parts = page.path.split("/");
  if (parts.length > 1 && page.parent) crumbs.push({ name: page.parent, path: `/${parts.slice(0, -1).join("/")}` });
  crumbs.push({ name: page.title, path: `/${page.path}` });
  const ld: Record<string, unknown>[] = [breadcrumbLd(crumbs)];
  if (page.path === "contact/contact-us") ld.push(await contactLd());

  return (
    <>
      <JsonLd data={ld} />
      <CmsPage blocks={page.blocks} />
    </>
  );
}

/** Contact page: the company as a local business, with the phone, email and address from Site settings. */
async function contactLd(): Promise<Record<string, unknown>> {
  const { site, contact, social, theme } = await getLayout();
  return {
    "@type": ["RealEstateAgent", "LocalBusiness"],
    "@id": `${SITE_URL}/#localbusiness`,
    name: site.site_name,
    url: `${SITE_URL}/contact/contact-us`,
    image: theme.logo_light ?? undefined,
    telephone: contact.hotline || contact.sales_phone || undefined,
    email: contact.email || undefined,
    address: contact.address ? { "@type": "PostalAddress", streetAddress: contact.address, addressLocality: "Dhaka", addressCountry: "BD" } : undefined,
    sameAs: Object.values(social).filter(Boolean),
    parentOrganization: { "@id": `${SITE_URL}/#organization` },
  };
}

export default function Page({ params }: PageProps<"/[...slug]">) {
  return (
    <Suspense fallback={<div className="page-fallback" aria-busy />}>
      <Content params={params} />
    </Suspense>
  );
}
