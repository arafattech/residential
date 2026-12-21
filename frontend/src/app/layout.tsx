import type { Metadata } from "next";
import { preload } from "react-dom";
import localFont from "next/font/local";
import { Noto_Sans_Bengali } from "next/font/google";
import { FloatingButtons } from "@/components/FloatingButtons";
import { SiteFooter } from "@/components/SiteFooter";
import { SiteHeader } from "@/components/SiteHeader";
import { Analytics } from "@/components/Analytics";
import { JsonLd } from "@/components/seo/JsonLd";
import { socialList } from "@/components/SocialIcons";
import { SmoothScroll } from "@/components/SmoothScroll";
import { CursorCircle } from "@/components/CursorCircle";
import { RouteLoader } from "@/components/RouteLoader";
import { Suspense } from "react";
import { getLayout } from "@/lib/api";
import { SITE_URL } from "@/lib/seo";
import "./globals.css";

/** Avenir has no Bengali letters; some news posts are in Bangla, so those letters fall back to this font. */
const bengali = Noto_Sans_Bengali({ subsets: ["bengali"], weight: ["400", "500"], variable: "--font-bengali", display: "swap", preload: false });

const avenir = localFont({
  src: [
    { path: "./fonts/Avenir-Roman.woff2", weight: "400", style: "normal" },
    { path: "./fonts/Avenir-Medium.woff2", weight: "500", style: "normal" },
    { path: "./fonts/Avenir-Black.woff2", weight: "900", style: "normal" },
  ],
  variable: "--font-avenir",
  display: "swap",
  fallback: ["sans-serif"],
});

function iconType(url: string): string | undefined {
  const ext = url.split("?")[0].split(".").pop()?.toLowerCase();
  return ({ png: "image/png", ico: "image/x-icon", svg: "image/svg+xml", jpg: "image/jpeg", jpeg: "image/jpeg", gif: "image/gif", webp: "image/webp" } as Record<string, string>)[ext ?? ""];
}

export async function generateMetadata(): Promise<Metadata> {
  const { site, theme } = await getLayout();
  const suffix = (site.title_suffix ?? "").trim();
  const title = site.site_title || site.site_name;
  return {
    metadataBase: new URL(SITE_URL),
    // pages set their own title; the ending from Site settings is added to it ("Gulshan Tower | Pilestone")
    title: { default: title, template: suffix ? `%s ${suffix}` : "%s" },
    description: site.meta_description || undefined,
    applicationName: site.site_name,
    // Favicon from Admin > Site settings > Theme. Without one, the browser asks for /favicon.ico (public/favicon.ico).
    icons: theme.favicon
      ? { icon: [{ url: theme.favicon, type: iconType(theme.favicon) }], shortcut: theme.favicon, apple: theme.favicon }
      : undefined,
    verification: {
      google: site.search_console_tag || undefined,
      other: site.bing_verification ? { "msvalidate.01": site.bing_verification } : undefined,
    },
    openGraph: { siteName: site.site_name, type: "website", title, description: site.meta_description || undefined, images: site.og_default_image ? [{ url: site.og_default_image }] : undefined },
    twitter: { card: "summary_large_image", site: site.twitter_handle || undefined },
  };
}

// Applies the visitor's saved LIGHT/DARK choice before the first paint (no flash).
// First load (page opened or refreshed): the loader stays until the picture at the top of the page (the banner) is in, at least 0.7s
// and at most 8s, then fades out. It cannot be a React effect: the loader must keep covering the page before React has started.
const LOADER_OUT = `(function(){var l=document.querySelector(".site-loader");if(!l)return;var t0=Date.now(),gone=false;function out(){if(!gone){gone=true;l.setAttribute("data-out","")}}function wait(){var a=document.querySelectorAll("main img:not([loading='lazy'])");for(var i=0;i<a.length;i++){var r=a[i].getBoundingClientRect();if(r.width>200&&r.top<innerHeight&&!a[i].complete)return true}return false}(function tick(){if(gone)return;var d=Date.now()-t0;if(d>=8000||(d>=700&&document.readyState!=="loading"&&!wait()))return out();setTimeout(tick,100)})()})();`;

const THEME_INIT = `try{var t=localStorage.getItem("site-theme");if(t==="dark"||t==="light")document.documentElement.dataset.theme=t}catch(e){}`;

export default async function RootLayout({ children }: LayoutProps<"/">) {
  const layout = await getLayout();
  const { theme, site } = layout;
  const loaderSrc = theme.loader ?? "/img/loader.png";
  preload(loaderSrc, { as: "image" }); // the loader must be on screen the moment it is needed, not after it has downloaded

  // Theme colours chosen in the admin become CSS variables (--site-bg, --site-accent ...).
  const vars = Object.entries(theme.css_variables)
    .filter(([name, value]) => /^--site-[a-z-]+$/.test(name) && /^#[0-9a-fA-F]{3,8}$/.test(value))
    .map(([name, value]) => `${name}:${value}`)
    .join(";");

  const sameAs = Object.values(layout.social).filter(Boolean);
  const orgLd = [
    {
      "@type": "Organization",
      "@id": `${SITE_URL}/#organization`,
      name: site.site_name,
      url: SITE_URL,
      logo: theme.logo_light ?? undefined,
      sameAs: sameAs.length ? sameAs : undefined,
      contactPoint: layout.contact.hotline ? [{ "@type": "ContactPoint", telephone: layout.contact.hotline, contactType: "customer service", areaServed: "BD", availableLanguage: ["en", "bn"] }] : undefined,
    },
    {
      "@type": "WebSite",
      "@id": `${SITE_URL}/#website`,
      name: site.site_name,
      url: SITE_URL,
      publisher: { "@id": `${SITE_URL}/#organization` },
      // the project search on /projects?q=
      potentialAction: { "@type": "SearchAction", target: { "@type": "EntryPoint", urlTemplate: `${SITE_URL}/projects?q={search_term_string}` }, "query-input": "required name=search_term_string" },
    },
  ];

  return (
    <html lang="en" className={`${avenir.variable} ${bengali.variable} h-full antialiased`} suppressHydrationWarning>
      <head>
        <style dangerouslySetInnerHTML={{ __html: `:root{--loader-image:url(${JSON.stringify(loaderSrc)});${vars}}` }} />
        <script dangerouslySetInnerHTML={{ __html: THEME_INIT }} />
      </head>
      <body className="flex min-h-full flex-col">
        <a href="#main" className="sr-only-text focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[200] focus:bg-background focus:p-3">
          Skip to content
        </a>
        <SmoothScroll />
        <CursorCircle />
        <Suspense fallback={null}>
          <RouteLoader src={loaderSrc} />
        </Suspense>

        {/* first loader (page opened or refreshed): same image as while changing pages */}
        <div className="site-loader" aria-hidden>
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src={loaderSrc} alt="" width={100} height={100} />
        </div>

        <SiteHeader siteName={site.site_name} menu={layout.menu} social={socialList(layout.social)} brochure={layout.brochure} />
        <main id="main" className="flex-1">
          {children}
        </main>
        <SiteFooter layout={layout} />
        <FloatingButtons whatsapp={layout.contact.whatsapp} />
        <JsonLd data={orgLd} />
        <Analytics ids={layout.analytics} />
        <script dangerouslySetInnerHTML={{ __html: LOADER_OUT }} />
        <noscript>
          <style>{".site-loader{display:none}"}</style>
        </noscript>
      </body>
    </html>
  );
}
