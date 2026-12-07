import { getLayout } from "@/lib/api";

/** Temporary home. The real home page (hero slider, stats, featured projects ...) is built in Phase 5. */
export default async function Home() {
  const { site } = await getLayout();
  return (
    <section className="flex min-h-screen flex-col items-center justify-center gap-4 px-[var(--gutter)] text-center">
      <h1 className="m-0 text-5xl font-medium uppercase tracking-[0.25em] md:text-7xl">{site.site_name}</h1>
      <p className="m-0 text-xl tracking-[0.4em] text-accent">{site.tagline}</p>
      <p className="m-0 mt-8 text-sm opacity-50">Phase 3: site frame (header, menu, footer). Page content arrives in the next phases.</p>
    </section>
  );
}
