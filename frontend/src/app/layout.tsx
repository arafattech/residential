import type { Metadata } from "next";
import localFont from "next/font/local";
import { Noto_Sans_Bengali } from "next/font/google";
import { FloatingButtons } from "@/components/FloatingButtons";
import { SiteFooter } from "@/components/SiteFooter";
import { SiteHeader } from "@/components/SiteHeader";
import { socialList } from "@/components/SocialIcons";
import { SmoothScroll } from "@/components/SmoothScroll";
import { getLayout } from "@/lib/api";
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

const SITE_URL = process.env.NEXT_PUBLIC_SITE_URL ?? "http://localhost:3000";

export async function generateMetadata(): Promise<Metadata> {
  const { site, theme } = await getLayout();
  return {
    metadataBase: new URL(SITE_URL),
    title: site.site_title || site.site_name,
    description: site.meta_description || undefined,
    applicationName: site.site_name,
    icons: theme.favicon ? { icon: theme.favicon } : undefined,
    verification: site.search_console_tag ? { google: site.search_console_tag } : undefined,
    openGraph: { siteName: site.site_name, type: "website" },
  };
}

// Applies the visitor's saved LIGHT/DARK choice before the first paint (no flash).
const THEME_INIT = `try{var t=localStorage.getItem("site-theme");if(t==="dark"||t==="light")document.documentElement.dataset.theme=t}catch(e){}`;

export default async function RootLayout({ children }: LayoutProps<"/">) {
  const layout = await getLayout();
  const { theme, site } = layout;

  // Theme colours chosen in the admin become CSS variables (--site-bg, --site-accent ...).
  const vars = Object.entries(theme.css_variables)
    .filter(([name, value]) => /^--site-[a-z-]+$/.test(name) && /^#[0-9a-fA-F]{3,8}$/.test(value))
    .map(([name, value]) => `${name}:${value}`)
    .join(";");

  return (
    <html lang="en" className={`${avenir.variable} ${bengali.variable} h-full antialiased`} suppressHydrationWarning>
      <head>
        {vars && <style dangerouslySetInnerHTML={{ __html: `:root{${vars}}` }} />}
        <script dangerouslySetInnerHTML={{ __html: THEME_INIT }} />
      </head>
      <body className="flex min-h-full flex-col">
        <a href="#main" className="sr-only-text focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[200] focus:bg-background focus:p-3">
          Skip to content
        </a>
        <SmoothScroll />

        {theme.logo_light && (
          <div className="site-loader" aria-hidden>
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img className="logo-light" src={theme.logo_light} alt="" width={190} height={46} />
            {/* eslint-disable-next-line @next/next/no-img-element */}
            {theme.logo_dark && <img className="logo-dark" src={theme.logo_dark} alt="" width={190} height={46} />}
          </div>
        )}

        <SiteHeader siteName={site.site_name} logoLight={theme.logo_light} logoDark={theme.logo_dark} menu={layout.menu} social={socialList(layout.social)} />
        <main id="main" className="flex-1">
          {children}
        </main>
        <SiteFooter layout={layout} />
        <FloatingButtons whatsapp={layout.contact.whatsapp} />
      </body>
    </html>
  );
}
