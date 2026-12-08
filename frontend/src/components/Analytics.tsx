import Script from "next/script";
import type { Layout } from "@/lib/api";

/**
 * Tracking scripts, only for IDs set in admin. IDs are checked against the format of each service,
 * so a typo in settings can never inject code. GTM and GA4 load after the page is interactive;
 * Clarity (heatmaps) waits until the browser is idle.
 */
export function Analytics({ ids }: { ids: Layout["analytics"] }) {
  const gtm = /^GTM-[A-Z0-9]{4,12}$/.test(ids.gtm_id.trim()) ? ids.gtm_id.trim() : "";
  const ga4 = /^G-[A-Z0-9]{4,14}$/.test(ids.ga4_id.trim()) ? ids.ga4_id.trim() : "";
  const pixel = /^\d{5,20}$/.test(ids.meta_pixel_id.trim()) ? ids.meta_pixel_id.trim() : "";
  const clarity = /^[a-z0-9]{6,20}$/i.test(ids.clarity_id.trim()) ? ids.clarity_id.trim() : "";

  return (
    <>
      {/* one shared queue, created before any tag loads */}
      {(gtm || ga4) && <Script id="datalayer-init" strategy="afterInteractive">{`window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}window.gtag=gtag;`}</Script>}
      {gtm && (
        <Script id="gtm" strategy="afterInteractive">
          {`(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','${gtm}');`}
        </Script>
      )}
      {ga4 && (
        <>
          <Script src={`https://www.googletagmanager.com/gtag/js?id=${ga4}`} strategy="afterInteractive" />
          <Script id="ga4" strategy="afterInteractive">{`gtag('js',new Date());gtag('config','${ga4}');`}</Script>
        </>
      )}
      {pixel && (
        <Script id="meta-pixel" strategy="afterInteractive">
          {`!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','${pixel}');fbq('track','PageView');`}
        </Script>
      )}
      {clarity && (
        <Script id="clarity" strategy="lazyOnload">
          {`(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,"clarity","script","${clarity}");`}
        </Script>
      )}
      {gtm && (
        <noscript>
          <iframe src={`https://www.googletagmanager.com/ns.html?id=${gtm}`} height="0" width="0" style={{ display: "none", visibility: "hidden" }} title="Google Tag Manager" />
        </noscript>
      )}
    </>
  );
}
