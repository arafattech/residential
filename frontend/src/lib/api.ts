import { cacheLife, cacheTag } from "next/cache";

/** Shape of GET /api/v1/layout (Laravel LayoutController). */
export type MenuNode = {
  id: number;
  label: string;
  url: string | null;
  new_tab: boolean;
  children: MenuNode[];
};

export type Layout = {
  site: {
    site_name: string;
    tagline: string;
    site_title: string;
    title_suffix: string;
    meta_description: string;
    og_default_image: string | null;
    twitter_handle: string;
    search_console_tag: string;
    bing_verification: string;
  };
  contact: {
    hotline: string;
    sales_phone: string;
    whatsapp: string;
    email: string;
    land_email: string;
    address: string;
  };
  social: Record<"facebook" | "instagram" | "youtube" | "linkedin" | "tiktok", string>;
  footer: { copyright: string; footer_text: string };
  analytics: Record<"gtm_id" | "ga4_id" | "meta_pixel_id" | "clarity_id", string>;
  map_api_key: string;
  theme: {
    colors: Record<string, string>;
    css_variables: Record<string, string>;
    font_family: string;
    logo_light: string | null;
    logo_dark: string | null;
    favicon: string | null;
    loader: string | null;
  };
  menu: MenuNode[];
  /** The Brochure (Admin > Site settings > Brochure): in_header / in_menu are its two switches; null = no PDF uploaded. */
  brochure: { label: string; url: string; download_url: string; in_header: boolean; in_menu: boolean } | null;
};

export const API_URL = process.env.API_URL ?? "http://localhost:8000/api/v1";

/**
 * Site-wide data (menu, contacts, theme, logos). Cached for 60 seconds; Laravel also clears it the
 * moment something is saved in the admin (POST /api/revalidate -> revalidateTag("layout")).
 */
async function fetchLayout(): Promise<Layout> {
  "use cache";
  cacheLife({ stale: 300, revalidate: 60, expire: 3600 });
  cacheTag("layout");

  const res = await fetch(`${API_URL}/layout`);
  if (!res.ok) throw new Error(`Layout API returned HTTP ${res.status}`);
  return (await res.json()) as Layout;
}

/** Same as fetchLayout but never throws: the shell still renders (without a menu) if the API is down. */
export async function getLayout(): Promise<Layout> {
  try {
    return await fetchLayout();
  } catch {
    return FALLBACK_LAYOUT;
  }
}

export const FALLBACK_LAYOUT: Layout = {
  site: { site_name: "Pilestone", tagline: "Strong foundations. Lasting impressions.", site_title: "Pilestone | Engineering & Construction in Bangladesh", title_suffix: "", meta_description: "", og_default_image: null, twitter_handle: "", search_console_tag: "", bing_verification: "" },
  contact: { hotline: "", sales_phone: "", whatsapp: "", email: "", land_email: "", address: "" },
  social: { facebook: "", instagram: "", youtube: "", linkedin: "", tiktok: "" },
  footer: { copyright: "", footer_text: "" },
  analytics: { gtm_id: "", ga4_id: "", meta_pixel_id: "", clarity_id: "" },
  map_api_key: "",
  theme: { colors: {}, css_variables: {}, font_family: "Avenir", logo_light: null, logo_dark: null, favicon: null, loader: null },
  menu: [],
  brochure: null,
};
