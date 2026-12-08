# Analytics and SEO: what is built, where to set it, how to check it

Everything below is editable from the admin: **Admin > Site settings > Analytics & SEO**, plus the SEO box on each page, project and news post. Nothing needs a developer after launch.

---

## 1. Analytics

### 1.1 What loads

| Tool | Admin field | ID format (checked) | When it loads |
|---|---|---|---|
| Google Tag Manager | Google Tag Manager ID | `GTM-XXXXXXX` | after the page is interactive (+ `<noscript>` iframe) |
| Google Analytics 4 (direct) | Google Analytics 4 ID | `G-XXXXXXXXXX` | after the page is interactive |
| Meta (Facebook) Pixel | Meta Pixel ID | digits only, 5–20 | after the page is interactive, sends `PageView` |
| Microsoft Clarity (heatmaps, recordings) | Microsoft Clarity ID | letters/digits, 6–20 | when the browser is idle (does not slow the page) |

Rules:
- **Empty ID = that tool is not loaded at all.** No ID is set now, so nothing tracks today. (No Shanta IDs were copied, on purpose.)
- An ID that does not match the format is ignored, so a typo can never inject code into the site.
- Use **either** GTM **or** GA4 direct, not both with the same GA4 tag inside GTM, or every visit is counted twice. Best practice: put only the GTM ID, and add GA4, Meta Pixel and Clarity as tags inside GTM. The separate fields exist for owners who do not use GTM.
- Code: `frontend/src/components/Analytics.tsx` (loaded once in `app/layout.tsx`), events in `frontend/src/lib/track.ts`.

### 1.2 Events the site sends

| Event | When | Extra data | Also sent to |
|---|---|---|---|
| `form_submit` | a form is sent: Contact, Landowners, Clients forms | `form` = the form key | dataLayer (GTM), `gtag` (GA4), Meta Pixel `Lead` |
| `form_submit` | project inquiry form on a project page | `form: project_inquiry`, `project` = slug | same |
| `form_submit` | job application | `form: job_application`, `job` = slug | same |
| `whatsapp_click` | the floating WhatsApp button | `page` = path | dataLayer, gtag |

Events fire only after the server accepted the form (not on a failed submit). Tracking never breaks the page: any error is swallowed.

In GTM: create a Custom Event trigger named `form_submit`, then a GA4 Event tag using it; read `form` with a Data Layer Variable. Mark `form_submit` as a **Key event** (conversion) in GA4.

### 1.3 Lead source tracking (inside the CRM, no tool needed)

Even with no analytics ID, every website lead stores in the CRM: the page it came from (`page_url`), IP, and the **UTM values** (`utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`) if the visitor arrived on a link like `/projects/helix?utm_source=facebook&utm_medium=cpc&utm_campaign=helix-launch`. Open a lead in Admin > CRM to see them. Use UTM links in every ad and post so the sales team sees which campaign produced which lead.

### 1.4 Not built (decide before launch)

- **No cookie consent banner.** Analytics tags load for everybody. If you target visitors under GDPR / similar rules, a consent banner is needed. Tell me and I add one (tags load only after Accept).
- No server-side tracking / Conversions API.
- The "Map API key" field exists in settings but is **not used**: maps are OpenStreetMap (Leaflet), no key needed.

---

## 2. SEO on every page

One helper (`pageMeta` in `frontend/src/lib/seo.ts`) builds all of this the same way on every page, so nothing is forgotten:

- **Title**: page title + the ending from settings (for example `| Shanta Holdings`). If the title already contains the site name it is not doubled.
- **Meta description**: one line, max about 160 characters, cut at a word (long imported text is shortened automatically).
- **Canonical URL**: always the clean address of the page (no `?filter` copies).
- **Open Graph + Twitter card**: title, description, image, site name. Link previews on Facebook, WhatsApp, LinkedIn, X use this.
- **Share image**: the page's own image, else the **Default share image** from settings (use 1200 x 630 px).
- **robots**: a page can be hidden from Google (`noindex`) where needed.

### 2.1 Where to edit per page

| Content | Admin place | Fields | If left empty |
|---|---|---|---|
| Pages (About, Life at Shanta, Privacy, ...) | Pages > edit > SEO box | page title (max 70), description (max 200), share image | default title / description / image from settings |
| Projects | Projects > edit | SEO title, SEO description, share image | project name + location, default description, project picture |
| News posts | News > edit | page title (max 160), meta description (max 300), social share image | post title, first part of the text, post picture |
| Home, Projects lists, Careers | set in the code (Home uses Site settings default title) | the Home page title and description come from Site settings; the list pages use fixed titles | ask a developer to change a list page title |

Good habit: title 50–60 characters, description 120–160 characters, one sentence about the page, include the project name and area (for example "Helix, North Gulshan").

### 2.2 Site-wide settings (Site settings > Analytics & SEO)

| Field | What it does |
|---|---|
| Default page title | title for pages that have none (the Home page) |
| Title ending on every page | for example `\| Shanta Holdings` |
| Default meta description | fallback description |
| Default share image | fallback share picture (1200 x 630) |
| X (Twitter) handle | `@shantaholdings`, used on cards |
| Google Search Console verification code | prints the verification tag in the page head |
| Bing Webmaster verification code | prints the `msvalidate.01` tag |
| robots.txt | free text; empty = the default below |

Default robots.txt (the `Sitemap:` line is always added):
```
User-agent: *
Allow: /
Disallow: /admin
Disallow: /api/
Disallow: /preview
```

---

## 3. Structured data (JSON-LD, what Google shows as rich results)

| Page | Types |
|---|---|
| Every page | `Organization` (name, logo, social links) and `WebSite` with `SearchAction` (site search box in Google) |
| Every inner page | `BreadcrumbList` (Home > Projects > Helix in the result) |
| Project page | `ApartmentComplex` / `Place` with address and latitude/longitude |
| News post | `NewsArticle` (headline, date, image) |
| Job page | `JobPosting` (only while the job is open) |
| Location page (`/projects/location/gulshan`) | `CollectionPage` + `ItemList` of the projects there |
| Contact page | `RealEstateAgent` / `LocalBusiness` (phone, email, address from Site settings) |

Test any live page with Google's **Rich Results Test** (search.google.com/test/rich-results).

---

## 4. Sitemap, robots, redirects, 404

- **`/sitemap.xml`** is an index of `/sitemaps/pages.xml`, `projects.xml`, `news.xml`, `locations.xml` and `jobs.xml` (jobs appears only while a job is open). Each link has `lastmod`; pages, projects and news also list their images (image sitemap). Only published, already-visible content is listed (drafts, future-dated and closed jobs are not). It updates itself within minutes of an admin save. Today: pages 20, projects 95, news 69, locations 15.
- **`/robots.txt`**: from the setting above.
- **Redirect manager** (Admin > Redirects): old address, new address or full link, 301 (permanent) or 302 (temporary), active, note. Works within a second of saving. **When you change the slug (address) of a project, news post or job, a 301 from the old address is added automatically**, so old Google links and shares do not break.
- **Real 404**: a wrong address returns HTTP status 404 with the styled 404 page (not a fake "200 page not found"). Closed jobs, unpublished and future-dated items also give 404.
- `/about-us` and `/contact` redirect to the first sub page (`/about-us/our-story`, `/contact/contact-us`) with a 307 (temporary) redirect.
- Error pages: styled 404, 500 and a last-resort page.

---

## 5. Speed and accessibility (helps ranking)

- Pages are pre-rendered HTML (real text in the page source, good for Google), one `<h1>` per page, every image has an `alt` (decorative ones are empty on purpose).
- Home explore videos load only when near the screen. The project list keeps its height while loading (no layout jump).
- Lighthouse, desktop, local production build:

| Page | Performance | Accessibility | Best practices | SEO |
|---|---|---|---|---|
| Home | 95 | 97 | 100 | 100 |
| Project | 99 | 97 | 96 | 100 |
| News | 99 | 95 | 100 | 100 |

  Mobile (Lighthouse's slower test): Home 85, Project 83. Layout shift is 0 everywhere. Run again any time: `cd frontend && npm run lighthouse`.
- Known small items: white MENU / LIGHT labels over a hero photo are flagged for contrast (they sit on the picture); the brand olive text on cream is 3.5:1; per-image alt text cannot be edited in admin yet (alt comes from the page, project or news title).

---

## 6. Owner steps after the site is live

1. Site settings > Analytics & SEO: set title ending, default description, **default share image**, X handle.
2. Set the real domain: `NEXT_PUBLIC_SITE_URL=https://example.com` in `frontend/.env.production` (canonical links, sitemap and robots use it; today they show `localhost`).
3. **Google Search Console**: add the domain, paste the verification code in settings (or verify by DNS), then submit `https://example.com/sitemap.xml`.
4. **Bing Webmaster Tools**: same, paste the code, submit the sitemap.
5. Create **GTM** (or GA4), paste the ID, open the site, check **GA4 > Realtime** shows your visit, submit a test form and check the `form_submit` event.
6. Optional: Meta Pixel ID (use Meta Pixel Helper extension to confirm `PageView` and `Lead`), Clarity ID.
7. Paste a project link and a news link into a share preview (Facebook Sharing Debugger, LinkedIn Post Inspector, or WhatsApp) and check image + title.
8. Run PageSpeed Insights (pagespeed.web.dev) on Home and one project.
9. Use UTM links in every ad and campaign post.
10. In Search Console after a few days: check **Pages** (indexed vs not), **Sitemaps** (success), **Enhancements** (Breadcrumbs, Jobs).

---

## 7. Quick test commands (developer)

```bash
curl -s https://example.com/robots.txt
curl -s https://example.com/sitemap.xml
curl -sI https://example.com/projects/does-not-exist | head -1     # HTTP 404
curl -sI https://example.com/old-address | head -3                  # 301 + location
curl -s https://example.com/projects/helix | grep -o '<title>[^<]*' # title in the HTML
```
