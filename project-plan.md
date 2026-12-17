# Project Plan: Real Estate Developer Website + CRM

Reference site: https://shantaholdings.com (Shanta Holdings, "setting standards", Dhaka real estate developer).

**Goal:** rebuild the same site. Frontend looks and behaves the same (same sections, sliders, animations). **Everything is dynamic**: sliders, text, images, menus, projects, counters, forms. Admin changes all of it from the CRM/admin panel, with no code change.

Stack: public site in **Next.js**, backend + admin + CRM in **Laravel**.

**Decisions from owner (2026-12-07):**
- Copy **everything** from Shanta: same colours, fonts, layout, animations, text, logo and images. Owner will replace branding later from the admin.
- **SEO-friendly is a core requirement** (section 8.1): SSR/ISR, per-page meta, JSON-LD, sitemap, redirects, fast Core Web Vitals, all controlled from admin.
- No "template placeholder" rule. Seed the database with Shanta's real content and images so the first build looks identical.
- Anything not needed will simply be edited or hidden by the owner in the CRM/admin. We do not decide that now.

**Update (2026-12-09):** the admin and CRM no longer use Filament. `backend/` is a new Laravel 12 / PHP 8.2 app with a custom admin (same admin URLs, roles, database and API answers as before; no Filament, no Livewire). The Filament version is kept in `backend-old/` for reference. Wherever this plan says "Filament", read "the custom admin". How it is built (one place per job: toasts, delete confirm, uploads, validation): `backend/README.md`.

**Update (2026-12-09, later):** who may do what is no longer written in the code by role name. Every role has a list of permissions (`<area>.<ability>`, for example `pages.edit`, `leads.view-all`) that a Super Admin ticks on the new **Roles** page (`/admin/roles`): make a role, tick what it may do, give it to people on the Users page. The five built-in roles start with exactly what they always had (a migration gives it to the roles that exist). Super Admin may do everything; nobody can give a role that carries more than they have themselves. Details: `backend/README.md` (Roles and permissions).

**Update (2026-12-14):** four things were added after Phase 10 (details in "After Phase 10", before Phase 11). (1) **Pages > New page**: the owner can make a page in the admin (for example Privacy Policy) and choose in the same form where it shows in the menu. (2) A tile picker with search for **Add section** in every page builder. (3) A **Brochure**: upload a PDF in Site settings, a Brochure button / menu link shows on the site, and `/brochure` opens the PDF to read and download; header and sidebar each have their own on/off switch. (4) The project runs on a test server, `http://test.residential.lan` (guide: `backend/server-diploy.md`). Tests: 564 pass.

> Source: every menu item, sub-menu, page, project list (Ongoing, Upcoming, Completed), news page, project detail, dark mode, fonts and colours of the reference site were opened and recorded on 2026-12-07 (sections 1 to 3).

---

## 1. Reference site map (menu, clicked one by one)

Header: logo (left), **LIGHT/dark toggle**, **MENU** button (right). MENU opens a right-side dark slide-in panel with a **Search Projects** box, the links below, "Follow Us" social icons, and CLOSE. Sub-menus open inside the panel with a BACK button. A floating **WhatsApp chat** button sits bottom-right on every page.

| # | Menu item | URL | Sub-items |
|---|---|---|---|
| 1 | Home | `/` | none |
| 2 | About Shanta (sub-menu) | | |
| 2.1 | Our Story | `/about-us/our-story/` | |
| 2.2 | Our Team | `/about-us/our-teams/` | |
| 2.3 | Why Shanta? | `/about-us/why-shanta/` | |
| 2.4 | Our Businesses | `/about-us/our-businesses/` | |
| 2.5 | Our Clients | `/about-us/our-clients/` | |
| 2.6 | EHS | `/about-us/ehs/` | |
| 2.7 | CSR | `/about-us/csr/` | |
| 3 | Projects (sub-menu) | `/projects/` | |
| 3.1 | Ongoing | `/projects/?status=ongoing` | |
| 3.2 | Upcoming | `/projects/?status=upcoming` | |
| 3.3 | Completed | `/projects/?status=completed` | |
| 3.4 | Project detail | `/projects/{slug}` | |
| 4 | Life At Shanta | `/life-at-shanta/` | |
| 5 | Careers | `/career/` | |
| 6 | News & Events | `/news-events/` | |
| 7 | Contact Us (sub-menu) | | |
| 7.1 | Contact | `/contact/contact-us/` | |
| 7.2 | Landowners | `/contact/landowners/` | |
| 7.3 | Clients | `/contact/clients/` | |
| 8 | Privacy Policy | `/privacy-policy/` | none |

Social links (menu panel): Facebook, Instagram, YouTube, LinkedIn, TikTok. WhatsApp: `+8801678666444`.

### 1.1 Design tokens (measured from the live site)

| Token | Value |
|---|---|
| Font family | **Avenir** (self-hosted woff2: Avenir Roman 400, Avenir Medium 500, Avenir Black 900). Fallback `sans-serif` |
| Page background (light) | `#FFFAF4` (rgb 255,250,244) |
| Page background (dark) | `#212121` |
| Body/heading text (light) | `#3C3C3B` |
| Text on dark / hero | `#FFFFFF` |
| **Accent (olive)** | `#8E8A1F` (counters, links, status text, section arrows); alt `#978C21` |
| Footer bg | `#F3EBDD` (light mode); `#5F613A` seen in dark mode |
| Filter bar bg (projects) | `#827466` (taupe, measured 2026-12-09), overlay on hero |
| Amenities section bg | `#D5DED4` (sage green) |
| Menu panel bg | `#111111`, overlay `rgba(0,0,0,0.7)` |
| Light grey UI | `#D7D2CE` |
| Body size | 16px, weight 400; lead paragraph about 24.7px / line-height 37px, weight 500 |
| Headings | UPPERCASE; H2 80px / 84px line-height weight 500; project title H1 40px; hero "setting standards" huge thin, very wide letter-spacing |
| Counters | about 49px, weight 500, accent colour |
| Theme switch | Pill toggle labelled LIGHT / DARK, olive knob. Switching sets page bg to `#212121` and text to white |

All tokens live in Laravel `settings` (theme group) and are exposed through `/api/v1/layout` as CSS variables, so the owner can change colours and fonts without code.

### 1.2 Asset sources

- Original CMS is Wagtail at `cms.shantaholdings.com/media/images/...`. Image renditions in use: `fill-1920x1080` (hero, avif), `fill-2560x1440` (page banners, webp), `fill-481x600` and `fill-395x289` (cards), plus `.original.jpg/png`.
- Fonts: `/_nuxt/Avenir-Roman`, `Avenir-Medium`, `Avenir-Black` woff2.
- Also loaded: loader GIF, Google Tag Manager, GA4, Meta Pixel, Microsoft Clarity. Keep analytics IDs as admin settings.
- Asset import step: a Laravel Artisan command crawls every page, downloads images and the logo into Media Library, and seeds records. See section 11.

**Global footer (every page):** Hotline `16634` · Sales `+88 01678666444` · Email `info@shantaholdings.com` · copyright line · "Made By" credit · office address (Tejgaon, Dhaka 1208).

---

## 2. Page-by-page content (what must be rebuilt, and what admin controls)

### 2.1 Home `/`
| Section | What it is | Admin-editable |
|---|---|---|
| Hero | Huge thin headline "setting standards" (wide letter-spacing) over a **full-width image slider pinned while scrolling**. About 6 slides (Aura lobby, rooftop pool, courtyard, lobby, towers, skyline). Slides change with scroll and use a **vertical-slice distortion/ripple transition**. The image starts inside the frame, expands to full viewport width as you scroll, then the page continues | Headline, slides (image, order, on/off), transition type |
| Intro | Large paragraph on the right ("Our real estate portfolio is a mark of distinction..."), small night-skyline image bottom-left, fades in on scroll | Text, image |
| Value marquee | Scrolling strip: PRIME LOCATIONS . LEADING CONSULTANTS . TOP QUALITY MATERIALS . UNCOMPROMISING SAFETY . ON-TIME DELIVERY . PROFESSIONAL MANAGEMENT | Items |
| Featured Projects | **Slider** of cards: type tag (Commercial), name (Dhaka Tower), address, "View Project" | Pick projects, order |
| Stats band | Centered "Witness, As We **Transform Your** Land to a **Landmark**" (mixed regular/bold words) + 6 **animated count-up numbers** in accent colour, positioned around a tall building image: Total Area Built 11M+ (Million sft), Number of Projects 115+, Years Since Inception 21, Happy Clients 1500+, Completed Projects 67, Total Area in Pipeline 18M+ (Million sft). Last values captured at end of animation; all editable | Heading with bold markers, label, number, suffix |
| Projects map | Outlined big word "PROJECTS", a **Google map in a grey panel** with olive pins for projects; filter bar overlays the map bottom (All Locations, Project Status, Project Type) | Map style, pins from project lat/lng, filters |
| Explore | Heading "EXPLORE" + horizontal **scroll panels / video cards**: Dhaka Tower ("Bangladesh the land of prosperity"), See it to believe it (logo video card), Magnus, Lakeside developments in Bashundhara, This is Shanta, Forum, Transforming land into landmarks. Each card: image or video, title text, link | Panels (image/video, title, subtitle, link), order |
| Businesses | Outlined word "BUSINESSES" over a **horizontal card carousel** with prev/next arrows. Each card: photo, category label, olive "+" button that opens the group's companies. Categories: Construction, Financial Services, Retail, Healthcare and Education, Insurance, Property Management, F&B | Categories (image, label), companies inside each |
| Let's Connect | Big "LET'S CONNECT", two link rows (Clients, Landowners) with arrow icons, handshake photo on the right | Text, links, image |
| Footer | Beige bar: hotline, sales, email left; address right; copyright + "Made by" credit; round social icons; floating up-arrow button | Settings |

### 2.2 About Shanta
- **Our Story**: "Foundation" long story (RMG roots 1988, STS Group, Shanta Holdings founded 2005, Shanta Lifestyle 2022, Shanta Life Insurance); READ MORE toggle; "Who We Are"; **Logo rationale**; Vision; Mission; **6 Core Values** (Integrity, Commitment, Innovation, Quality Focus, Agility, Valuing People) as expandable items.
- **Our Team**: two groups, each a row of people. Managing Director and CEO show an inline paragraph with **SHOW MORE +**; everyone else has **SHOW BIO +**. Clicking opens a **full-screen overlay**: left = round close (x), name (bold caps), title (olive), bio paragraphs; right = full-height portrait photo. Long bios scroll inside the left column. Plus "The Team" text (200+ employees). Seed people:
  - **Board of Directors:** Mr. Khondoker Monir Uddin (Managing Director; full bio on page: founder and promoter, Dhaka University accounting graduate, CIP since 2000, founder/MD of STS Group, former Chairman Dhaka Bank, MD Shanta Securities), Mrs. Jasmine Sultana (Director), Mr. Saif Khondoker (Director), Ms. Mayesha Khondoker (Director).
  - **Senior Management Team:** Mr. M. Habibul Basit (CEO, joined Oct 2015), Mr. Md. Mujibur Rahman (Executive Director; 35+ years, Procurement and Legal), Mr. Mir Mahmud Ali Dilip (Executive Director; 34+ years, Planning and Coordination), Mr. M. Anisul Haque, FCMA (Executive Director, Group Finance; 25+ years).
  - Bio summaries: **Jasmine Sultana:** wife of Mr. Monir, Dhaka University bachelor's, key stakeholder in Shanta's success, ex-Chairperson of Dhaka Bank, recognised CIP. **Saif Khondoker:** BBA (Strategic Management) University of Toronto, MBA Rotman, PMP certified; leads strategy, marketing, branding, design innovation; Chairman of Shanta Asset Management and Shanta Life Insurance PLC; trustee at Ashulia Women and Children Hospital. **Mayesha Khondoker:** Director responsible for founding Shanta Lifestyle and Shanta Multiverse (MD); on the boards of Shanta Life Insurance and Shanta Asset Management; ex-Head of Corporate Branding and Market Communications at Evercare Hospital Dhaka; MBA University of Warwick (Distinction), BCom York University. **Mujibur Rahman:** 35+ years in management, with SHL since inception. **Dilip:** 34+ years real estate; led Apollo Hospitals Dhaka, ISD, DPS Dhaka, Digonto, The Glass House. **Anisul Haque:** 25+ years finance, practising Cost and Management Accountant, FCMA (ICMAB).
  - The full bio text is imported by the import command (section 11); the screenshots above are only for the plan. Each person record: photo, name, title, group, short text, full bio (rich text), order.
- **Why Shanta?**: banner image, intro + 6 pillar cards (image 395x289, title, text: Prime Locations, Top Consultants, Highest Quality Materials, Uncompromising Safety, On-Time Delivery, Professional Management) + **"Firsts of Shanta" slider** with 9 slides, counter "1 / 9". Each slide = project photo (481x600), headline, project name:
  1. First 25-storied twin towers of the country: Forum
  2. The first 40 storied skyscraper of the country: Pinnacle
  3. An iconic 1.6 million sft, 40-storied commercial development: Dhaka Tower
  4. First FAR compliant building with a parking-free ground floor: Chandralok
  5. First international standard commercial building: Shanta Western Tower
  6. First true condominium with 150 units: Digonto
  7. Fastest built hotel project in the country, 134 keys: Amari Dhaka
  8. First steel and glass high-rise structure: The Glass House
  9. First building with a fully unitized double-glazed curtain wall-system: Skymark
- **Our Businesses**: banner heading "OUR BUSINESSES" (outline text overlapping the image grid), then a **3-column photo mosaic of 7 tiles** (large, uneven tiles, edge to edge). Each tile = category photo + category title + its companies:
  - Financial Services: Shanta Securities, Shanta Asset Management, Shanta Equity
  - Retail: Shanta Lifestyle (Natuzzi Italia showroom photo)
  - Insurance: Shanta Life Insurance
  - Construction: Shanta Engineering and Construction
  - Property Management: Shanta Property Management
  - F&B: Shanta Multiverse (The White Canary Cafe)
  - Healthcare and Education: STS Group (Sister Concern)
  The company names exist in the page HTML; the tile overlay appears with scroll animation. Same data feeds the home "Businesses" carousel (the olive "+" opens the company list).
- **Our Clients**: intro + client **logo wall**.
- **EHS**: Environmental Protection (6 bullets), Health, Hygiene & Well-being (4 bullets), Safety (5 bullets).
- **CSR**: heading + 5 initiatives (Ashulia Women and Children Hospital, Ashulia Nursing College, The Crescent Academy, Sonaimuri Welfare Activities, Upcoming 500-bed Medical College & Hospital).

### 2.3 Projects `/projects/`
- Hero image with heading "Exclusive Properties In Prime Locations".
- Filter bar: **Location** (15: Banani, Gulshan, Baridhara, Tejgaon, Mirpur, Uttara, Bashundhara, Dhanmondi, Paribagh, Eskaton, Banasree, Cantonment, Baily Road, Mohammadpur, Indira Road), **Status** (Ongoing, Upcoming, Completed; has an x to clear), **Project Type** (Residential, Commercial), and a **Search Projects** box.
- Grid of cards (image, name, address). Status from the URL query selects the filter on load.
- Hero banner image over a dark overlay; the filter bar (taupe `#75716D`) overlaps the hero bottom; the grid sits below on cream. Selected status shows a clear (x) icon. Search is live as you type.
- Seed list, **Ongoing (20)** with address: Bishaler Bari (Plot 06, Road 69, North Gulshan), Helix (Plot 02, Road 90, North Gulshan), Shalmolee (Plot 57, Road 6/A, Dhanmondi), Dhaka Tower (203-204, Tejgaon I/A), Mirage (1369, 1370; Block L, Bashundhara R/A), Nirantar (Road 02 & 03, Block H, Bashundhara R/A), Vista (212, Tejgaon), Magnus (Plot 02, Road 80, North Gulshan), Luxor (Plot 07, Road 51 & 54, North Gulshan), Liberty (Plot 16, Dutabash Road, Baridhara), Feroza (Plot 09, UN Road, Baridhara), Prism (Plot 26, Gulshan Avenue), Evermore (Plot 4/1, Road 75 and 80, North Gulshan), Oasis (1373, Block L, Bashundhara R/A), Moin's Harbour (Plot 58, Road 5/A, Dhanmondi), Majesta (Plot 06, Road 67, North Gulshan), Zenith (199, Bir Uttam Mir Shawkat Sarak, Tejgaon), Iris (Plot 14, Road 1, Baridhara), Inani (Plot 3/A, Road 58, North Gulshan), Atlantis (Plot 18, Road 62, North Gulshan).
- **Upcoming (8; 3 are "Unnamed" placeholders, keep as drafts):** Protidhoni (Plot 1528-29, 1584-85, Block-I, Bashundhara R/A), Solaris (Plot 1383-84, 1433-34, Block I, Bashundhara R/A), Eden Residences (Road 86, North Gulshan), Unnamed (Road 67, Gulshan), Proticchobi (Plot 1452-53, 1508-09, Block-I, Bashundhara R/A), Utopia (Mirpur DOHS Road), Unnamed (Gulshan 1 Circle), Unnamed (Road 51, Gulshan).
- **Completed (20):** Divine (56, UN Road, Baridhara), Adore (Plot 33, Road 43, Gulshan), Affinity (Plot 29, Road 11, Baridhara), Forum (187, 188/B, Bir Uttam Mir Shawkat Sarak, Tejgaon), Aura (Road 83, North Gulshan), La Bijou (Plot 1, Road 1, Block-K, Baridhara), Shanta Western Tower (186, 188/B, Bir Uttam Mir Shawkat Sarak, Tejgaon), Skymark (18, Gulshan Avenue), Maaya (Road 7 & 13, Gulshan), Nawratan (3, Nawratan Colony, Bailey Road), Olympus (Road 62, North Gulshan), Pinnacle (190, Bir Uttam Mir Shawkat Sarak, Tejgaon), Pristine (Plot 02, Road 10, Baridhara), Avira (Road 21, Banani), Zephyr (Road 100 & 103, Gulshan), The Regal (Plot 03, Road 84, Gulshan), The Glass House (Plot 2, Block SE(B), Gulshan Avenue), Virtue (Sector 4, Uttara), Celestial (Road 18, Banani), Zen (Road 137, Gulshan).
- Not on the lists but referenced elsewhere (seed as completed or hidden): Chandralok, Digonto, Amari Dhaka.

### 2.4 Project detail `/projects/{slug}` (example: Feroza)
- **Full-screen hero**: project image with the project name in huge white caps, round scroll-down button.
- **At a Glance**: heading, olive "STATUS: ONGOING", address, a tall photo overlapping the hero bottom on the left, description paragraph, and a **2-column facts grid** (small bold label + value): land area (Kathas), orientation of the land, facing, specialty, front road width, size of apartments, **RAJUK approval no**.
- **Big numbers row**: floors label (e.g. "G + 12"), apartments, basements, parking, shown large and thin. The site shows `0` when a value is empty; our version hides empty items.
- **Features & Amenities**: sage-green (`#D5DED4`) full-width section; left = image slider with "2 / 4" counter and round prev/next arrows; below = 2-column list of line icons + label (about 20 items: grand double-height entry and reception lobby, lush green lawn, children's play area, hotel grade swimming pool, steam retreat, dedicated service lobby and lift, double-glazed window system, central water treatment plant, dedicated fire stairs with UL certified doors, CCTV and PA system, fully equipped fitness studio, gazebo, fully furnished party lounge, rooftop BBQ zone, professional landscaping and lighting, VRF AC, multi-level basement parking with mechanical ventilation, management office, firefighting and smoke detection, full load backup generator). **Amenity icons** are inline single-colour SVG line icons (black fill, viewBox varies, e.g. 41x38 for the swimming pool), uploaded per amenity in the original CMS and fading in on scroll. We keep a shared **Amenity library** (label + SVG) in admin: pick amenities per project from the library or add a new one with its own SVG. The import command pulls each project's SVGs into the library, de-duplicated by label.
- **Gallery**: heading, centered image carousel (portrait and landscape mixed) with lightbox.
- **Project Location**: heading plus a **custom area-outline map** (the neighbourhood shape, e.g. Baridhara, in beige with an olive pin and project name), not a Google map. Admin uploads the area SVG per location, pin position is set per project. Link to Google Maps from lat/lng.
- **"Interested?" form**: Name*, Contact Number*, Email*, Message*, SUBMIT. Becomes a CRM lead tied to the project.
- **Explore More Projects**: 4 related cards.

### 2.5 Life At Shanta
Heading, "Unleash Your Potential with Shanta's Winning Team!" copy, **Current Openings** link, and **employee testimonial slider** (name, quote, role).

### 2.6 Careers `/career/`
Outline heading "CURRENT OPENINGS" over a black-and-white banner image that reveals on scroll, then a taupe **Filter by Department** dropdown (All plus 9 departments: Customer Relation & Sales, Customer Services, Engineering, Finance & Accounts, FMS, Human Resource Management, Information Technology, Marketing, Planning & Coordination) and the job list (currently a beige "No Jobs Available" empty state). Job detail + apply form is our addition (CV upload).

### 2.7 News & Events
- Page: big "NEWS & EVENTS" heading, right-aligned "Stay updated with us", **pill filter tabs: All / News / Event**.
- Cards in a 3-column grid: cover image, huge thin day number ("13") overlapping the image bottom-left, "Nov 2026" and a small "News" tag, title. About 12+ posts; some Bangla (e.g. Prothom Alo coverage), so the site needs Bangla text and fonts support.
- Slug pattern `/news-events/{slug}/` (e.g. `shanta-holdings-launches-helix`).
- **Detail page** (`/news-events/{slug}/`): "Back" link, small "News & Event" label, title, date, large cover image, rich-text body that starts with "Source: ... Date: ..." lines, then paragraphs and extra images.
- Seed posts seen: Evolving home in Dhanmondi (13 Nov 2026), Helix commencement (04 Nov 2026), two Bangla press items (13 Oct 2026), Prism launch (28 Sep 2026), A Home Framed by Nature and Elegance Amidst Tranquility (24 Aug 2026), Future of Real Estate Lies in Safety & Sustainability (28 Jul 2026), Shanta Pinnacle engineering (05 Jul 2026), Pinnacle handover (20 Apr 2026), A Continued Mark of Financial Strength (14 Mar 2026), A New Standard of Living in Banani (05 Feb 2026), and older ones.

### 2.8 Contact
- **Contact Us**: cards linking to Landowners and Clients, "Get In Touch" form (Name, Email, Message, Contact Number), hotline/sales/email, **Find Us** Google map.
- **Landowners**: "A message for landowners" copy; mail `land@shantaholdings.com`; form: Name, Email, Contact Number, **Land Address\***, **Land Size\***, Message.
- **Clients**: "A message for clients" copy; form: Name\*, Email, Contact Number\*, Message.

### 2.9 Privacy Policy
Plain rich-text page (What We Collect, How We Use Your Information, Website and Cookies, Data Protection and Access, Changes to Policy).

---

## 3. "Everything dynamic" rule

Nothing is hard-coded in Next.js except layout and animation code. Every string, image, link, number, menu entry and slider slide comes from the Laravel API and is editable in the admin.

| Area | How admin controls it |
|---|---|
| Header/menu | Menu builder: items, nested sub-items, order, show/hide, link target. Search box, logo (light + dark), social links, WhatsApp number |
| Sliders | ~~One generic **Slider** model (`sliders` + `slides`)~~ **Removed later:** the website never read this list; every slider on the site is a section of a page, project or news post. The list, its API and its tables were dropped. Sliders are edited where they appear: home hero and project cards (Pages > Home), Firsts of Shanta (Pages > Why Shanta), testimonials (Pages > Life At Shanta), project photos (Projects), news photos (News & Events). |
| Pages | `pages` + ordered **blocks** (JSON): hero, text, stats, marquee, cards, team, logo wall, accordion, form, map. Admin adds, removes and reorders blocks. **New page** button makes a page with its own address and menu place (see "After Phase 10") |
| Home sections | Each section is a block with its own on/off switch and ordering |
| Counters | Block with rows of label / number / suffix |
| Projects | Full CRUD, filters data (locations, statuses, types) managed as lists |
| Forms | Form builder: fields, required flags, destination (lead type), notification emails, success message |
| Global settings | Hotline, sales number, email, land email, address, footer text, copyright, map coordinates, colours, SEO defaults |
| SEO | Per page and per project: title, description, OG image |
| Theme | Light/dark logos and accent colour from settings |
| Brochure | Site settings > Brochure: PDF, button name, two switches (top bar, slide-out menu). The site shows the button and the `/brochure` page from it |

---

## 4. Target architecture

```
Next.js (public site, SSR/ISR, SEO)  ──REST/JSON──►  Laravel API  ──►  MySQL
                                                       │
Laravel admin panel (CMS + CRM)  ◄─────────────────────┤
                                                       ├─ Queue (Redis): mail, notifications
                                                       └─ Storage: local/S3 + image conversions
```

- Folders under `/var/www/html/residential`:
  - `frontend/` Next.js (App Router, TypeScript, Tailwind)
  - `backend/` Laravel 11+ (API + admin)
- Public pages are server-rendered or ISR for SEO. The reference site is a client-rendered SPA that shows crawlers an empty body; this is a deliberate improvement.
- On every publish, Laravel calls a webhook to Next.js `/api/revalidate` so edits go live in seconds.

### Stack choices
| Layer | Choice |
|---|---|
| Frontend | Next.js (App Router), TypeScript, Tailwind, `next/image` |
| Animation/sliders | Swiper (sliders), GSAP + ScrollTrigger (hero shrink, scroll panels, counters), Lenis (smooth scroll), WebGL/canvas shader (hero ripple transition) |
| Forms | react-hook-form + zod |
| Backend | Laravel, Sanctum, Spatie Permission (roles) |
| Admin/CMS/CRM UI | **Filament** (CRUD, repeaters for blocks/slides, dashboards) |
| Media | Spatie Media Library (responsive conversions, webp) |
| Maps | Google Maps embed/JS API (key from settings) |
| DB | MySQL 8 |
| Queue/Cache | Redis |
| Mail | SMTP or Mailgun; Laravel notifications |
| Spam control | Cloudflare Turnstile or reCAPTCHA + rate limiting |

---

## 5. Data model (Laravel)

**CMS**
- `menus`, `menu_items` (menu_id, parent_id, label, url / page_id, order, is_active)
- ~~`sliders`, `slides`~~ (dropped, see Sliders above)
- `pages`: id, slug, title, blocks (JSON), is_published, seo fields
- `projects`: id, slug, name, tagline, status (`upcoming|ongoing|completed`), type (`residential|commercial`), location_id, address, lat, lng, land_area, land_orientation, facing, specialty, front_road_width, apartment_size, rajuk_approval_no, floors_label, apartments, basements, car_parking, description, hero_image, is_featured, sort_order, is_published, seo fields
- `locations` (name, slug, **area_svg** outline for the project-location map), `project_statuses`, `project_types` (admin-managed lists). `projects` also gets `pin_x`, `pin_y` (pin on the area outline), `hero_video`, `show_on_map`.
- `home_panels` (Explore cards: image or video, title, subtitle, link, order), `business_categories` + `businesses` (carousel cards with "+" popup), `news_categories` (News, Event tabs)
- `amenities` + pivot `project_amenity` (sort_order)
- `project_images` via media library (collections: `hero`, `gallery`, `floor_plans`, `thumbnail`)
- `stats` (label, value, suffix, group)
- `team_members`: name, title, group (`board|senior`), photo, short_bio, full_bio, order
- `businesses` + `business_categories`; `clients` (logo wall); `testimonials`; `csr_items`; `ehs_items`
- `news_posts`: title, slug, category, date, cover, body, gallery, is_published
- `jobs`: title, department_id, location, description, deadline, is_open; `departments`
- `job_applications`: job_id, name, email, phone, cv (media), status
- `forms`, `form_fields` (form builder) and `form_submissions` (raw payload, feeds leads)
- `settings`: key/value (contacts, social, footer, colours, map key)

**CRM**
- `leads`: id, type (`client|landowner|contact|project_inquiry|career`), name, email, phone, message, project_id (nullable), land_address, land_size, source, status (`new|contacted|site_visit|negotiation|won|lost`), assigned_to, budget, preferred_unit_size, utm fields, ip, timestamps
- `lead_activities` (note, call, email, visit, status_change), `lead_tasks` (follow-ups with due date)
- `customers`: converted leads
- `units`, `bookings` (phase 2)
- `users`, `roles`, `permissions`: Super Admin, Admin, Sales Manager, Sales Agent, Content Editor

---

## 6. API (public, consumed by Next.js)

```
GET  /api/v1/layout                  (menu tree, settings, footer, socials, logos)
GET  /api/v1/pages/{slug}            (blocks, SEO; slides/stats resolved inside blocks)
GET  /api/v1/home                    (hero slider, featured, stats, panels, businesses)
GET  /api/v1/sliders/{key}   (removed, see Sliders above)
GET  /api/v1/projects?location=&status=&type=&q=&page=
GET  /api/v1/projects/{slug}
GET  /api/v1/projects/{slug}/related
GET  /api/v1/filters                 (locations, statuses, types)
GET  /api/v1/team, /clients, /businesses, /testimonials
GET  /api/v1/news, /api/v1/news/{slug}
GET  /api/v1/jobs?department=
GET  /api/v1/forms/{key}             (field definitions)
POST /api/v1/forms/{key}/submit      (creates lead; throttled, captcha)
POST /api/v1/job-applications        (multipart CV)
GET  /api/v1/brochure/download       (the uploaded Brochure PDF as a file; 404 without one)
```
`GET /api/v1/layout` also carries `brochure` (label, PDF address, download address, `in_header`, `in_menu`; `null` when no PDF is uploaded).
API Resources for response shapes, cached list endpoints, Form Requests for filter validation, cache busted on every admin save.

---

## 7. Frontend (Next.js)

Routes mirror the reference exactly: `/`, `/about-us/{our-story|our-teams|why-shanta|our-businesses|our-clients|ehs|csr}`, `/projects`, `/projects/[slug]`, `/life-at-shanta`, `/career`, `/news-events`, `/contact/{contact-us|landowners|clients}`, `/privacy-policy`, `/brochure` (only while a PDF is uploaded), plus `404`, `sitemap.xml`, `robots.txt`, OpenGraph and JSON-LD.

Shared: header + slide-in menu panel, light/dark toggle, WhatsApp float button, footer, block renderer (maps CMS block type to React component), slider component (Swiper), scroll animations, skeletons, form toasts, `next/image`.

A **block renderer** turns each `pages.blocks` entry into a component, so admin-built pages look identical to the reference layouts.

---

## 8. CRM features (Filament admin)

1. Dashboard: new leads today/week, by type, by source, by project, funnel by status, my follow-ups due.
2. Lead list: filters (type, status, project, source, assignee, date), search, bulk assign, CSV export.
3. Lead detail: timeline (activities, notes, calls, tasks, status changes). Landowner leads show land address and size.
4. Round-robin auto-assign; email/SMS to the assignee on a new lead.
5. Convert lead to customer.
6. Role-based access: agents see their own leads; managers see all.
7. Content management: menus, sliders, pages/blocks, projects, team, news, jobs, applications, forms, settings.
8. Audit log (Spatie Activitylog).
9. Phase 2: unit inventory, bookings, payment schedule, reports.

---

## 8.1 SEO (built in from day one, all editable from admin)

The reference site is a client-rendered Nuxt SPA; crawlers see an empty body until JS runs. Ours must be fully crawlable and fast.

**Rendering**
- Next.js App Router, server components, SSR/ISR for every public page. Real HTML in the first response (no loader-only shell).
- On-demand revalidation from Laravel on every save, so edits reach Google fast.
- One canonical URL per page. Keep the reference URL pattern (`/projects/{slug}`, `/news-events/{slug}/`) and 301 any old or changed slug (redirect manager in admin).
- Filter pages: `/projects?status=ongoing` canonicalises to a clean landing URL, and gets static landing pages `/projects/ongoing`, `/projects/upcoming`, `/projects/completed`, plus location pages `/projects/location/{slug}`.

**Per-page metadata (admin fields on every page, project, news post, job, location)**
- `<title>`, meta description, canonical, robots (index/noindex), OpenGraph title/description/image, Twitter card. Sensible auto-defaults from page content if left empty; templates in settings (e.g. `{project} | {address} | {site name}`).
- Fixes a gap on the reference: its `<title>` pattern is "Page | Section" and meta description is empty.

**Structured data (JSON-LD, generated from CMS data)**
- `Organization` + `WebSite` (with SearchAction for project search), `BreadcrumbList` on all inner pages.
- Project detail: `ApartmentComplex` / `Residence` or `Place` with address and geo, plus `Offer` where price exists.
- News: `NewsArticle`. Careers: `JobPosting`. Contact: `LocalBusiness` / `RealEstateAgent` with phone, address, opening hours.

**Crawl and index files**
- Auto `sitemap.xml` (split: pages, projects, news, jobs) with `lastmod` from the DB. Image sitemap for project galleries.
- `robots.txt` editable in admin; blocks admin/API/preview, points to sitemap.
- Hreflang ready for the later EN/BN switch.

**Performance and Core Web Vitals (ranking factor)**
- `next/image` with avif/webp, responsive `sizes`, `priority` only on the LCP image, lazy-load the rest, explicit width/height to stop layout shift.
- Self-host Avenir with `font-display: swap` and preload the two weights used above the fold.
- The pinned hero slider and WebGL transition load after first paint; first slide is plain HTML/CSS so LCP is not blocked. Respect `prefers-reduced-motion`.
- Code-split sliders, map and animation libraries per page. Google Maps loads on interaction or when in view.
- Analytics and pixels (GTM, GA4, Meta, Clarity) loaded via `next/script` `afterInteractive`/`lazyOnload`, IDs from settings.
- Targets: LCP < 2.5s, CLS < 0.1, INP < 200ms on mobile; Lighthouse SEO 100, Performance 90+.

**Content and markup**
- One `<h1>` per page, correct heading order (the reference uses decorative duplicated headings; ours uses one real heading plus CSS for the outline effect).
- Descriptive `alt` text per image (admin field, auto-filled from project name), real `<a href>` links for all nav (slider cards and menu are crawlable links, not JS clicks), semantic landmarks (`header`, `nav`, `main`, `footer`).
- Slider content must exist in the HTML (not only after JS).
- Friendly 404 and a soft-404 check, no duplicate trailing-slash variants.
- Mobile-first, accessible contrast (also helps SEO).

**Tracking and monitoring**
- Google Search Console and Bing verification tags in settings, GA4 events for form submits (lead conversions) and WhatsApp clicks, Clarity optional.
- Automated Lighthouse CI check on every deploy; fail the build if SEO or CWV scores drop under thresholds.

**Admin SEO tools (Filament)**
- SEO tab on every record (title, description, canonical, robots, OG image) with live Google-style preview and character counters.
- Redirect manager (301/302), sitemap and robots editors, schema toggles, site-wide title templates.

---

## 9. Phases (build one at a time, owner checks each)

### How we work

1. I build **one phase only**, then stop and send a short report: what was built, how to open it, what to click.
2. Owner checks it using the **"Owner check"** list in that phase and replies **OK** or lists the problems.
3. I fix problems first. Next phase starts only after OK. No phase is skipped or merged.
4. Each phase ends with something visible that runs (a URL or an admin page), not only code.
5. If something in a phase is blocked or unclear, I stop and ask instead of guessing.

**Local addresses used for checking (set up in Phase 0):**
- Public site (Next.js): `http://localhost:3000`
- Admin / CRM (Laravel + Filament): `http://localhost:8000/admin`
- API: `http://localhost:8000/api/v1/...`
- Folders: `/var/www/html/residential/backend`, `/var/www/html/residential/frontend`
- Machine already has: PHP 8.2, Composer 2.7, Node 24, npm 11, MySQL 8, Redis 7, Git.

| # | Phase | Visible result for owner | Rough size |
|---|---|---|---|
| 0 | Setup | Blank Laravel + Next.js running, admin login works | small |
| 1 | Data core + import | Database filled with Shanta content and images | large |
| 2 | Admin: settings, theme, menu, sliders | Owner edits menu, colours, logo, sliders in admin | medium |
| 3 | Frontend shell | Header, slide-in menu, footer, light/dark toggle, fonts | medium |
| 4 | Projects (admin + API + pages) | Projects list, filters, detail page, all editable | large |
| 5 | Home page | Full home with pinned hero, counters, map, explore, businesses | large |
| 6 | About pages | 7 About pages, team overlay, Firsts slider | medium |
| 7 | News, Life, Careers, Privacy | 4 pages, all editable | small |
| 8 | Contact forms + lead capture | 3 forms and the project inquiry form save leads | medium |
| 9 | CRM | Lead pipeline, dashboard, roles, notifications | large |
| 10 | SEO + performance + polish | Lighthouse scores, sitemap, JSON-LD, redirects | medium |
| 11 | Deploy | Live on a server with SSL and backups (test server `http://test.residential.lan` is up; the live domain is not) | medium |
| 12 | Later (not now) | Units, bookings, payments, Bangla switch | later |

---

### Phase 0: Setup

**Status: COMPLETED (2026-12-07), waiting for owner check. One item pending: MySQL (see below).**

**What was built**
- `backend/`: Laravel 12.75, Filament 5.12 admin panel at `/admin`, Sanctum, Spatie Permission, Media Library, Activitylog. User model wired for roles and API tokens. Seeder creates 5 roles and the Super Admin user. `GET /api/v1/ping` works.
- `frontend/`: Next.js 16.5, React 19, Tailwind 4, TypeScript. Avenir (Roman 400, Medium 500, Black 900) self-hosted via `next/font/local`. Colour tokens from section 1.1 in `globals.css`. Home page calls the API and shows "API connected".
- Redis 7 for cache and queue (via predis); cache read/write tested.
- `README.md` with run commands, `.gitignore` covers `.env` files.
- Checked: API returns 200, admin redirects to login, site shows "API connected: Residential (ok)", admin user password and role verified, lint and typecheck clean.

**Pending**
- ~~MySQL~~ Resolved in Phase 1: owner set MySQL credentials in `backend/.env`; database `residential` was in use (renamed to `pilestonebd` on 2026-12-17, same data).

**Notes**
- Empty `backend-crm/` folder is gone (owner removed it). `backend/` serves both API and CRM.
- Admin login email and password are fixed in `backend/database/seeders/SuperAdminSeeder.php` (changed on 2026-12-17: the `ADMIN_*` keys are gone from `.env`).

**Goal:** both apps exist, run, and talk to each other.

**Tasks**
- Create `backend/` (Laravel, latest stable) and `frontend/` (Next.js App Router, TypeScript, Tailwind).
- Install Filament, Sanctum, Spatie Permission, Spatie Media Library, Spatie Activitylog.
- Create MySQL database and `.env` files; Redis for cache and queue.
- Self-host Avenir font files in `frontend/`.
- Next.js calls a test endpoint `/api/v1/ping` on Laravel and shows the result.
- Create the first admin user.
- Add Git repo, `.gitignore`, README with run commands.

**Owner check**
- Open `http://localhost:8000/admin`, log in with the admin account I give you. Dashboard opens.
- Open `http://localhost:3000`. A page shows "API connected".
- Run the two commands from the README (`php artisan serve`, `npm run dev`) and both start without errors.

**Done when:** both URLs work and the README commands are correct.

---

### Phase 1: Data core and import

**Status: COMPLETED (2026-12-07), waiting for owner check.**

**What was built**
- MySQL 8 now in use (db `residential`, since renamed `pilestonebd`). Migrations + models: locations, project_statuses, media_assets, icons, settings, projects, pages, team_members, news_posts, job_departments, job_types, jobs_listings, leads, lead_activities, lead_tasks.
- `php artisan shanta:import [--skip-images] [--fresh]`: reads Shanta's public Wagtail CMS API (`cms.shantaholdings.com/api/v2`), so no HTML scraping was needed. Caches raw JSON, downloads every image, fills all tables, prints a report. Safe to re-run (resumable).
- `php artisan shanta:import-icons`: rebuilds the 57 amenity SVG icons from Shanta's JS chunks.
- Imported and verified in DB: **95 projects** (23 ongoing / 8 upcoming / 64 completed), 15 locations, 3 statuses, 8 team, 73 news/event/blog, 9 job departments, 20 jobs, 21 pages, **57 icons (57 with SVG)**, **2,133 images (1.4 GB, 0 failed)**, 18 settings (contacts + social links; analytics IDs left empty on purpose).
- Images are plain files in `backend/storage/app/public/cms/images/` (served at `/storage/cms/images/...`, needs `php artisan storage:link`). Next.js `next/image` does resizing, so no Media Library conversions yet.
- Admin (Filament) has a read-only list for every table. Projects list shows status/location names, filters (status, location, type), sorted in Shanta's order. Leads list is empty (CRM comes later).
- Viewed in browser: all lists load with correct totals; sample image URL serves; Feroza imported correctly (platinum layout, Ongoing, Baridhara, 20 amenities).

**Notes / risks**
- Real count is 95 projects, not the 48 first seen on the live site (the site list loads 20 per status).
- Three project layouts exist (residential / platinum / commercial); stored in `projects.layout`. Phase 4 must handle all three.
- Videos (mp4/Vimeo) stay as remote URLs, not downloaded.
- Blog and news can share a slug, so `news_posts.slug` is not unique; uniqueness is `(kind, slug)`.
- Shanta's analytics/tracking IDs were NOT imported.
- Admin tables are read-only for now; editing forms arrive in Phase 2 onward.
- Some admin lists (Pages, Settings, Media Assets) still show raw columns; they get proper forms later.

**Goal:** all Shanta content and images live in our database, so every later phase has real data to show.

**Tasks**
- Migrations and models for everything in section 5 (projects, locations, amenities, team, news, jobs, slides, stats, businesses, settings, menus, pages, forms, leads).
- Media Library setup with conversions (webp/avif, sizes from section 1.2).
- `php artisan shanta:import`: crawl the pages in section 1, download images, logo, fonts and amenity SVGs, and fill the tables.
- Seeders for fixed lists: 15 locations, statuses, types, 9 job departments, 7 business categories.
- Import report: counts of what was imported and a list of anything missing.

**Owner check**
- Open admin database pages (basic Filament list for each table is enough here) and confirm counts: **95 projects** (23 ongoing, 8 upcoming, 64 completed; the live site list loads 20 at a time, the CMS holds all 95), **15 locations**, **3 statuses**, **8 team people**, **73 news/event/blog posts** (45 news, 24 events, 4 blog), **9 job departments**, **20 jobs**, **21 pages** (home, about pages, indexes), **57 amenity icons with SVG**, and about **2,133 images** on disk.
- Open 3 random projects (for example Feroza, Dhaka Tower, Skymark): name, address, facts, amenities, hero and gallery images are present.
- Open the team list: all 8 names, titles, bios, photos.
- Check the import report: no unexpected "missing" items.

**Done when:** counts match and nothing is empty by mistake. **Risk:** some Shanta pages load content with JS only; the import uses a browser-based crawl for those.

---

### Phase 2: Admin foundation (settings, theme, menu, sliders)

**Status: COMPLETED (2026-12-07), waiting for owner check.**

**What was built**
- **Site Settings** screen (admin sidebar, tabs): Contact (hotline, sales phone, WhatsApp, emails, address), Social (5 links), Footer (copyright, extra text), Analytics & SEO (GTM, GA4, Meta Pixel, Clarity IDs, default title/description, Search Console code, map key; all empty by default), Theme (12 colours from section 1.1, font name, light/dark logo, favicon). Values live in the `settings` table.
- **Menu**: full Shanta menu seeded (21 items, 3 sub-menus). Edit, add, delete, parent select, "Shown" toggle per item, drag-to-reorder (also keyboard reorder).
- **Sliders**: generic slider with slides (title, subtitle, text, image, alt text, button text/link, show toggle, drag order, clone). **Removed later:** the website never read this list; every slider on the site is a section of a page, project or news post. The list, its API and its tables were dropped.
- **Users**: create/edit users and assign roles. Only Super Admin / Admin can open Users and Site Settings; Content Editor sees Menu plus content lists but not Settings or Users. Only a Super Admin can see or give the Super Admin role. **Later:** what each role may open or do is ticked on the Roles page (see the update at the top), starting from the lists above.
- **API:** `GET /api/v1/layout` (site, contact, social, footer, analytics, theme colours + ready CSS variables, font, logo URLs, nested active menu) (the `GET /api/v1/sliders/{key}` route from this phase was removed later). Layout is cached in Redis and cleared automatically on any change.
- Shanta logo (leaf + wordmark) copied as SVG, light and dark versions, in `backend/storage/app/public/branding/`.
- Seeder `SiteDefaultsSeeder` fills theme, logos, SEO keys and the menu (safe to re-run; run `php artisan db:seed --class=SiteDefaultsSeeder` on a new machine).
- Tests: `php artisan test --filter=Phase2Test` (6 tests: API contents, setting change reflected, hide + reorder menu, Content Editor blocked from Settings/Users, settings save, slider API). All pass. Tests use in-memory SQLite, never the real MySQL.

**Checked in the browser:** changed hotline and accent colour in Site Settings, `/api/v1/layout` returned the new values (then reverted); hid a menu item, it disappeared from the API (then restored); created a slider with 3 slides through the admin form, `/api/v1/sliders/{key}` returned 3 slides (then deleted it); Users page lists roles.

**Notes**
- Drag-and-drop reorder was verified through the same server call the drag uses (automated test); the browser tool could not simulate a mouse drag, so please try the drag once.
- Dark logo is the light logo with the wordmark recoloured white; replace it in Theme if Shanta's own dark logo differs.
- Home page sliders (hero, featured, etc.) will use their own structure in Phase 5; the generic slider is for extra banners.


**Goal:** the owner can control the global parts of the site from the admin.

**Tasks**
- Settings screen: contacts (hotline, sales, email, land email, address), social links, WhatsApp number, footer text, analytics IDs, Search Console tag, map key.
- Theme settings: all colours and font from section 1.1, light and dark logo.
- Menu builder: nested items, order, show/hide.
- Generic Slider and Slide manager.
- `GET /api/v1/layout` returns menu, settings, theme.
- Roles: Super Admin, Admin, Content Editor.

**Owner check**
- Change the hotline number in admin, then call `http://localhost:8000/api/v1/layout`: the new number appears.
- Reorder two menu items and hide one: the API response changes.
- Change the accent colour: the API returns the new value.
- Create a slider with 3 slides, drag to reorder.
- Log in as a Content Editor: cannot see Settings or Users.

**Done when:** every item above works with no code change.

---

### Phase 3: Frontend shell

**Status: COMPLETED (2026-12-07), waiting for owner check.**

**What was built (all data comes from `GET /api/v1/layout`)**
- **Header:** Shanta logo (light and dark version switch with the theme), LIGHT/DARK pill toggle, MENU + two-line burger. Header hides when scrolling down and returns on scroll up, gets a solid background once scrolled.
- **Slide-in menu panel** (520px, from the right, `#15171B`, dim overlay): Search Projects box (goes to `/projects?q=...`), top-level links, sub-menus for About Shanta / Projects / Contact Us with BACK, CLOSE, Follow Us icons. Items animate in one by one. Escape closes, page scroll is locked, focus moves into the panel. Full-width on phones. All links are real `<a href>` in the HTML (crawlable); sub-menus are in the HTML too.
- **Footer:** Hotline, Sales, Email, copyright (left); Address and social icons (right). Stacks on phones. Dark mode uses `#5F613A`.
- **WhatsApp float button** (wa.me link from the admin number) and **scroll-to-top** button.
- **Theme:** LIGHT/DARK saved in the browser (no flash on reload). Colours are CSS variables written from the admin Theme settings.
- **Smooth scroll** (Lenis), **loader** (logo fade at first load), **page fade** on every navigation, reduced-motion respected.
- **Block renderer skeleton** (`components/blocks/BlockRenderer.tsx`, register one component per CMS block type in later phases), **404 page**, skip-to-content link, one `<main>` landmark.
- **SEO base:** page title, description, Search Console tag, favicon, `metadataBase` come from the admin. 404 and placeholder pages are `noindex`.
- **Instant updates:** Laravel calls `POST /api/revalidate` (secret header) whenever settings or the menu are saved, so the site shows the change on the next reload. Without it the site refreshes itself within 60 seconds. Secret is `REVALIDATE_SECRET` in both `.env` files.
- API CSS variables renamed `--site-*` (avoids a clash with Tailwind).

**Checked in the browser:** menu opens, About Shanta / Back / link navigation / close all work (same layout as shantaholdings.com); LIGHT/DARK turns the page `#212121` and back, footer becomes `#5F613A`, choice survives reload; footer matches the reference; phone width (390px) header and menu work; browser console has no errors; `next build` passes (home is prerendered); lint and type check clean. Changing the hotline in Laravel shows in the site footer immediately.

**Notes**
- **Temporary:** `app/[...slug]/page.tsx` shows "This page is built in a later phase" for menu links whose pages do not exist yet (marked noindex). It is deleted as real pages are added in Phases 4 to 9.
- The home page is a placeholder until Phase 5.
- Not copied on purpose: the small "Made By" credit logo in the Shanta footer (third-party credit). The admin "Extra footer text" field can hold any credit line.
- Production note: `next build` needs the Laravel API running (menu and theme are fetched at build time and then refreshed).
- Analytics scripts (GTM/GA4/Pixel/Clarity) were added in Phase 10; the IDs are in Site Settings.


**Goal:** the frame of every page looks and behaves like Shanta.

**Tasks**
- Header: logo, LIGHT/DARK toggle, MENU button.
- Slide-in dark menu panel with sub-menus, BACK, Search Projects box, social icons (data from `/layout`).
- Footer (contacts, address, socials, copyright), WhatsApp float button, scroll-to-top.
- Light/dark theme, Avenir fonts, smooth scroll, page transition, loader.
- Block renderer skeleton, 404 page.

**Owner check** (compare side by side with shantaholdings.com)
- Click MENU: panel opens from the right; open About Shanta, Projects, Contact Us sub-menus; BACK works; CLOSE works.
- Toggle LIGHT/DARK: background becomes `#212121` and back.
- Footer shows the same contacts and address as the reference.
- Change a menu item in admin: it changes on the site after reload.
- Resize the window to phone width: header and menu still work.

**Done when:** shell matches the reference visually and is data-driven.

---

### Phase 4: Projects (first full vertical slice)

**Status: COMPLETED (2026-12-07), waiting for owner check.**

**What was built**
- **Admin (Filament):** Projects resource with tabs Basics (name, slug, status, location, type, layout, address, microsite link, published, order), Card & SEO (thumbnail, SEO title/description, share image) and Page content (a block builder: Banner, Overview with big numbers and facts, Text highlight, Amenities with icon picker and slider photos, Gallery, Video, VR, Location, Contact form). Drag rows in the list to set the order shown on the site. Icons resource (SVG paste, live preview, scripts stripped on save), Locations, Statuses, and the Pages resource (edit title, SEO, and the /projects hero heading and image) are editable. Content Editors can edit; Settings/Users stay Admin only.
- **API:** `GET /projects` (status, location, type, q, page, per_page), `/projects/filters`, `/projects-slugs`, `/projects/{slug}` (sections with resolved images and amenity SVGs, SEO, 4 related), `POST /projects/{slug}/inquiry` (creates a Lead, honeypot, 6 per minute), `GET /pages/{slug}`. Imported project content converted once to one clean block shape (`php artisan projects:canonicalize`). Admin saves tell the site to refresh instantly.
- **Site:** `/projects` (hero from admin, taupe filter bar with Location / Status (x) / Project Type dropdowns and live search, 2-column staggered grid, Clear, Load more as real `?page=N` links), landing pages `/projects/ongoing|upcoming|completed`, `/projects/[slug]` in three layouts (platinum 31, residential 53, commercial 11 projects) following the block order set in admin; slider with arrows and counter, Reveal animations, Interested form (Next proxies to Laravel `/api/inquiry`), related projects slider, white header over photo heroes.
- **SEO:** title/description/Open Graph from the admin SEO tab (falls back to name and address), canonical URL, Breadcrumb and Residence JSON-LD, all 95 projects prerendered, filtered/paged list views are `noindex,follow`.
- Menu items Ongoing/Upcoming/Completed now point to `/projects/ongoing` etc.

**Checked:** list, filters, live search ("mir" shows Mirage and Zenith), Clear, Feroza / Nawratan / Pinnacle in the browser; inquiry via the site makes a lead; editing a project in the admin shows on the site on the next load, a new published project appears on `/projects`; 13 PHP tests pass; lint, type check and `next build` clean.

**Notes**
- Reference shows the first 20 per status; ours shows all (23 ongoing, 8 upcoming, 64 completed) with Load more.
- An unknown project address returns the 404 page with `noindex` (HTTP status is 200 while streaming; fine for search engines because of noindex).
- Imported project `lat/lng` were unusable and are not used; the map is the area-outline image plus "View on Map" link.
- Amenity photos uploaded in admin get their size read from the file automatically.
- Gallery has no zoom/lightbox yet (can be added in Phase 10 polish).

**Goal:** projects work end to end: admin, API, public pages.

**Tasks**
- Filament Project resource: all fields, gallery, amenities picker (library with SVG), hero, location, SEO tab.
- API: list with filters (location, status, type, search), detail, related, filters list.
- `/projects`: hero, taupe filter bar, grid, live search, URL-synced filters, clear (x), landing URLs `/projects/ongoing` etc.
- `/projects/[slug]`: full-screen hero, At a Glance, facts grid, big numbers row (hides empty values), amenities slider on sage background, gallery, area-outline location map, "Interested?" form, related projects.
- Project inquiry form saves a lead (lead screen can be basic until Phase 9).

**Owner check**
- `/projects`: 20 ongoing cards by default as on the reference; switch to Upcoming (8) and Completed (20).
- Filter by Gulshan, then Residential, then search "mir"; Clear resets.
- Open Feroza: compare every section with the reference page.
- In admin, edit Feroza's name, one fact, and add an amenity: site updates.
- Submit the Interested form with test data: a lead appears in admin.
- Add a new project in admin with images and publish: it appears on `/projects`.

**Done when:** a new project can be created fully from admin and looks right.

---

### Phase 5: Home page

**Status: COMPLETED (2026-12-07), waiting for owner check.**

**What was built**
- **Hero:** huge thin "setting standards" headline, framed picture that widens to full width as you scroll, 10 slides on a timer (about 5.6 s) with a vertical-slice wipe drawn on a canvas (no WebGL needed). First slide is plain HTML for fast load; pauses off-screen; reduced-motion shows a still image.
- **Intro** paragraph and small image, **scrolling words strip** over a looping **video** (Vimeo background player, or an uploaded mp4).
- **Featured Projects:** full-screen slider (crossfade, arrows, dashes, auto 8 s, pauses on hover), picked projects in admin, small video box bottom right, separate phone image.
- **Numbers band:** mixed-weight heading (`**bold**` markers), six count-up numbers around the building image.
- **Projects map:** outlined PROJECTS word, map with olive pins (90 projects), filter bar (All Locations / Project Status / Project Type), popup card with link to the project, full-screen button; grey in light mode, dark in dark mode.
- **Explore:** centred panel slider (video plays on the active panel), **Businesses:** card carousel with "+" showing the group's companies, **Let's Connect.**
- Organization + WebSite JSON-LD, canonical, SEO title/description from admin.
- **Admin:** Pages > Home has a builder: hero slides (add/remove/reorder), intro, featured projects (pick from published projects), numbers, map, explore, businesses, connect. Delete a section to hide it. Project form got Map position (latitude/longitude). Saves refresh the site at once.
- **Data:** home content converted to one clean block shape (`php artisan home:canonicalize`, 11 videos, about 20 MB, saved to `storage/app/public/cms/videos`); map coordinates fixed from the map links (`php artisan projects:fix-coords`, 5 projects have no position and are not on the map).
- API: `GET /api/v1/home`, `GET /api/v1/projects-pins`.

**Checked in the browser:** every section scrolled top to bottom (light, dark, 390px phone width), slides advance, pin popup, Businesses "+", Explore and Featured arrows, video plays; hiding Businesses / changing a number / reversing hero slides in admin data changed the site; 14 PHP tests, lint, type check and `next build` pass.

**Notes**
- **Map uses OpenStreetMap tiles (Leaflet), not Google Maps**, because Google needs an API key with billing. The tiles are coloured grey/dark with CSS. For heavy production traffic use a hosted provider or Google (the key field exists in Site Settings).
- Reference hero uses WebGL distortion; ours is a slice wipe on canvas that looks similar and is lighter.
- Not copied: the faint building line-art behind the map and the decorative arcs around Explore.
- Explore/Featured videos are local files now (not hot-linked from shantaholdings.com).

**Goal:** the most complex page, matching the reference.

**Tasks**
- Hero: pinned image slider with scroll-driven image expand and ripple/slice transition (WebGL; crossfade fallback), "setting standards" headline, first slide as plain HTML for fast load.
- Intro paragraph, value marquee, Featured Projects slider.
- Stats band: count-up numbers, mixed-weight heading.
- Projects map: Google map with pins, filter bar overlay.
- Explore panels (images/videos), Businesses carousel with "+" popup, Let's Connect.
- All blocks editable in admin (add, remove, reorder).

**Owner check**
- Scroll slowly from top to bottom beside the reference: hero expands, images change, counters count up, map pins show, Explore and Businesses scroll sideways.
- Click a Featured Project card and a map pin: go to the right project.
- Admin: change hero slide order, one counter number, hide the Businesses block: home changes.
- Check on phone width and in dark mode.

**Done when:** all 9 sections match. **Risk:** the hero effect is the hardest part; if it hurts speed I will show you the crossfade fallback and ask.

---

### Phase 6: About pages

**Status: COMPLETED (2026-12-07), waiting for owner check.**

**What was built**
- All 7 About pages from the menu, plus **Policy & Activities**, are rendered from admin content (`/about-us/our-story`, `our-teams`, `why-shanta`, `our-businesses`, `our-clients`, `ehs`, `csr`, `policy-activities`). `/about-us` goes to Our Story.
- **Our Story:** banner with title overlapping the picture, Foundation with READ MORE (full text is in the page for search engines), Who We Are, logo rationale, Vision / Mission, 6 Values accordion.
- **Our Team:** featured Managing Director row, Board grid, Senior Management row. SHOW MORE / SHOW BIO opens a full-screen overlay (photo + full bio, long bios scroll, close with ×, Esc or click outside, page does not scroll behind it).
- **Why Shanta:** 6 pillar cards with "+" text, **Firsts of Shanta** slider (1 / 9, arrows, click a side slide, wraps around, floating small images and big name).
- **Our Businesses:** collage banner + 4-column tiles, "+" shows the group companies as links. **Our Clients:** logo wall. **EHS:** image collage, text blocks, floating picture. **CSR:** animated heading that lights up word by word + 3-column tiles with "+".
- **Admin:** Pages > pick a page > Content builder (19 section types: banner, story, columns, vision/mission, values, cards, firsts slider, tiles, logos, ...). Add / remove / reorder; text boxes are rich text and are cleaned (only safe tags kept). People are edited in **Team Members** (name, role, group, photo, bio, order by drag, published). Saving refreshes the site at once.
- **Data:** imported about-page blocks converted to one clean shape (`php artisan pages:canonicalize`, safe to run again). API: `GET /api/v1/pages/{path}` (blocks resolved, SEO title like "Our Story | About Shanta") and `/api/v1/pages-paths`.
- SEO: server-rendered HTML, canonical, title/description/share image per page (from admin SEO tab or page banner), pages pre-built for speed.

**Checked in the browser:** all 8 pages scrolled top to bottom against the reference (light, dark on Our Team, 390px phone width on Our Story / Our Team / Why Shanta); all 8 team overlays open and close; Firsts slider moves and counter changes; "+" tiles open; changing a team bio and a Firsts headline in the data changed the site within seconds (then reverted); 15 PHP tests, lint, type check and `next build` pass.

**Notes**
- Pages still holding old unconverted blocks (Life at Shanta, Contact pages) keep the "built in a later phase" notice until their phase.
- Banner picture starts framed and opens to full width during the first 250px of scroll (same as reference). Why Shanta cards and Businesses/CSR tiles show their text on mouse hover (dark panel); on touch screens the "+" button does it.
- Title overlap on banners uses a colour split instead of a blend mode, so it looks the same in every browser.
- Small differences from reference: card labels on Why Shanta are uppercase, EHS images are placed by position (first image is the small LEED badge).

**Tasks:** Our Story (logo rationale, vision, mission, 6 values, READ MORE), Our Team (rows, SHOW BIO full-screen overlay), Why Shanta (6 pillar cards, Firsts of Shanta slider 1/9), Our Businesses (mosaic), Our Clients (logo wall), EHS, CSR.

**Owner check**
- Visit all 7 URLs from the menu and compare with the reference.
- Our Team: open all 8 overlays; long bios scroll; close works.
- Firsts slider moves through 9 slides with the counter.
- Edit one team bio and one Firsts slide in admin: site updates.

---

### Phase 7: News, Life at Shanta, Careers, Privacy

**Status: COMPLETED (2026-12-08), waiting for owner check.**

**What was built**
- **News & Events** `/news-events`: big heading + "Stay updated with us" (editable), pill tabs All / News / Event (plain links, `?type=`), 3-column cards with the huge date number half over the image, month/year, small type tag, title. Cards load as you scroll (first 12 are in the page HTML). Bangla titles show in a Bangla font (Noto Sans Bengali; Avenir has no Bangla letters). 73 imported posts (45 news, 24 events, 4 blog; blog posts are not in the list but have their page).
- **News detail** `/news-events/{slug}`: Back, "News & Event", title, date, cover image, text, photo slider with arrows, SHARE bar (Facebook, LinkedIn, X as plain links, no tracking). NewsArticle structured data, canonical, share image.
- **Life at Shanta** `/life-at-shanta`: banner, animated heading, text with "Current openings" link, testimonial slider (3 people) with big names over the photos.
- **Careers** `/career`: banner, "Filter by Department" dropdown (9 departments, also works as links), job list or "No Jobs Available". **Job page** `/career/{slug}`: title, department / type / level / location, apply-by date, description, **Apply form** (name, email, phone, note, CV as PDF/Word up to 5 MB). JobPosting structured data.
- **Privacy Policy** `/privacy-policy`: comes from the page content, same text as the reference.
- **Admin:** News & Events (add / edit / delete: title, type, date, cover, text, more photos, SEO), Jobs (title, department, type, level, location, deadline, open on/off, description), Job departments (drag to reorder), **Job applications** (list, status New / Shortlisted / Interview / Rejected / Hired, CV download only for signed-in admins). Each application also creates a CRM lead of type "career". Pages > News & Events has the "Stay updated" line; Pages > Life at Shanta has a Testimonial slider section.
- **Safety:** CVs are stored privately (never a public link), only PDF/DOC/DOCX up to 5 MB, spam trap field, 5 applications per minute per visitor. A job disappears from the site after its deadline or when switched off.
- **API:** `GET /api/v1/news`, `/news/{slug}`, `/news-slugs`, `/jobs`, `/jobs/{slug}`, `/jobs-slugs`, `POST /api/v1/jobs/{slug}/apply`. New commands: `php artisan news:canonicalize` (moves old photo-slider data into "More photos"), `pages:canonicalize` now also converts Life at Shanta.

**Checked in the browser:** news list (light, dark, 390px), tabs, scroll loading (12 to 24 to 36), Bangla card, detail page with slider and share, career list, department filter, job page and form, Life at Shanta slider, Privacy page; an application sent through the website landed in admin data with a private CV and a lead (then removed); a test news post added in the database showed on the list, in the Event tab and not in the News tab (then removed); 23 PHP tests (8 new), lint, type check and `next build` pass.

**Notes**
- All 20 imported jobs are closed or past their deadline (same as the reference, which shows "No Jobs Available"). Add a job in admin to see the list.
- A missing news / job page shows "not found" with a noindex tag (real 404 status added in Phase 10).
- Life at Shanta slider does not loop (reference loops); arrows stop at the first and last person.
- Share links go to the public site address set in `NEXT_PUBLIC_SITE_URL`.
- Deleting many posts with one database command does not refresh the site at once (admin delete does); the site catches up within a minute.

**Tasks:** News list (All/News/Event tabs, big date cards), news detail, Life at Shanta (testimonial slider, current openings link), Careers (department filter, job list, job detail, apply form with CV upload), Privacy Policy.

**Owner check**
- News: switch tabs; open the Helix post; compare with the reference.
- Admin: add a news post with image and publish; it shows.
- Careers: add a job in "Engineering", filter by it; open it; submit an application with a PDF: it appears in admin.
- Life at Shanta slider works; Privacy text matches.

---

### Phase 8: Contact pages and lead capture

**Status: COMPLETED (2026-12-08), waiting for owner check.**
- Admin **Forms** (new menu item): name, short name, lead type (contact / client / landowner), look (underline or two-column boxes), submit label, success message, email to notify, on/off, and a drag-to-reorder list of fields (label, type, required, where it goes in the lead, placeholder, hint, column). 3 forms are installed: Contact, Landowners, Clients (`php artisan forms:install`, safe to run again).
- Site: Contact Us (big title and image, Landowners/Clients rows, Get in Touch with hotline/sales/email/address from Site Settings, Find Us map with a pin), Landowners and Clients pages with the boxed form. Pages use the CMS blocks `contact_hero`, `form`, `map` (editable in Pages).
- Spam protection: hidden honeypot field, 5 submits per minute per IP (6th gets 429), optional Cloudflare Turnstile (set `TURNSTILE_SECRET` in backend/.env and `NEXT_PUBLIC_TURNSTILE_SITE_KEY` in frontend/.env.local; off by default, widget not yet tried against the live service).
- Each submit creates a Lead (right type, land address/size, UTM and page URL), a form submission record, and an email to the notify address (landowners use the land email; mail goes to `storage/logs/laravel.log` while `MAIL_MAILER=log`). The project "Interested?" form on project pages now also sends the email.
- Leads list in admin: newest first, type badge, type filter.
- Tests: 33 pass (10 new in Phase8Test).
- Not done on purpose: the lead detail/CRM views are Phase 9; the map uses OpenStreetMap, not Google.

**Tasks:** Contact Us (cards, Get in Touch form, hotline/email, Find Us map), Landowners form (land address, land size), Clients form, shared form component driven by the admin form builder, spam protection (captcha + throttle), email notification, success message.

**Owner check**
- Submit each of the 3 forms with test data: you see success text, a lead in admin (type is correct), and an email in the mail log.
- Submit with empty required fields: clear errors.
- Submit 6 times quickly: throttle blocks.
- Admin: add a field to the Clients form; it appears on the site.

---

### Phase 9: CRM

**Status: COMPLETED (2026-12-09), waiting for owner check.**
- **Leads** (admin): list newest first with filters (type, status, project, source, assignee, not assigned, date range), search, column picker, bulk **Assign to...** and **Change status...** (managers), **Export CSV** of what the list shows (managers; Excel-safe). A lead opens in one page: contact, pipeline (status, owner, project, budget), land details for landowners, where it came from, a **Timeline** (notes, calls, emails, visits; status and owner changes are added automatically) and **Follow-up tasks** (due date, Mark done, overdue in red).
- **Round-robin**: every new lead (website forms, project inquiry, added in admin) goes to the Sales Agent who got a lead longest ago. Career leads are not assigned (HR). The agent gets a bell notification and an email (log mail for now).
- **Convert to customer** button on a lead: makes a Customer, marks the lead Won, adds a timeline line. **Customers** list in the menu.
- **Roles**: Super Admin / Admin / Sales Manager see all leads; Sales Agent sees only own leads (a direct link to someone else's lead gives 404) and cannot assign, export or delete. Only Super Admin / Admin can delete. Content Editor has no access to leads. These are the starting permissions of the built-in roles; a Super Admin can change them on the Roles page (Leads: View all leads and hand them out, Can be given leads, Gets new website leads by itself).
- **Dashboard**: New today / this week, Open leads, Won this month, Follow-ups due; charts by pipeline status, type and top projects; table of follow-ups due (agents see their own). Numbers follow the same role rule as the list.
- **Reminders**: `php artisan crm:remind` (scheduled every 5 minutes; needs the scheduler: `* * * * * php artisan schedule:run`) tells the task owner once when a follow-up is due.
- **Audit log** (Admins only): who changed what on leads and customers, when.
- Tests: 46 pass (13 new in Phase9Test).
- Not done on purpose: SMS (only bell + email), units/bookings (later), per-user "mine only" switch for managers.

**Tasks:** Lead list (filters, search, bulk assign, CSV export), lead detail timeline (notes, calls, tasks, status changes), pipeline statuses, round-robin assignment, notifications to assignee, convert to customer, dashboard (by source, project, status, due follow-ups), roles (Sales Manager sees all, Sales Agent sees own), audit log.

**Owner check**
- Walk a lead from New to Won, adding a note, call, and a follow-up task.
- Log in as Sales Agent: only own leads visible.
- Dashboard numbers match the lead list.
- Export CSV and open it.
- Assigned agent gets the notification.

---

### Phase 10: SEO, performance, polish

**Status: COMPLETED (2026-12-10), waiting for owner check.**
- **Sitemap**: `/sitemap.xml` is an index of `/sitemaps/pages.xml`, `projects.xml`, `news.xml`, `jobs.xml` (only when a job is open) and `locations.xml`, each with `lastmod`; projects, news and pages also carry an image entry (image sitemap). Only published, already-visible content is listed. Data comes from `GET /api/v1/seo/sitemap`.
- **robots.txt**: default blocks `/admin`, `/api/` and `/preview`; editable in Admin > Site settings > Analytics & SEO. The `Sitemap:` line is always added.
- **Redirect manager**: Admin > Redirects (old address, new address or full link, 301 / 302, active, note). Runs in `frontend/src/proxy.ts` from an in-memory list that refreshes within a second of saving. Changing the slug of a project, news post or job adds a 301 from the old address automatically (no chains; going back removes the loop).
- **Real 404 status**: addresses that do not exist (wrong project, news, job, location or page) now return HTTP 404 with the 404 page. The proxy checks them against `GET /api/v1/seo/paths`; new content is visible at once. Closed jobs, unpublished and future-dated items also give 404. So does a page whose menu item is switched off (Menu > "Show in menu" off): the page API, the lists above and the sitemap leave it out, and `GET /api/v1/seo/off-paths` tells the proxy which addresses to refuse, built-in pages like `/career` and `/projects/ongoing` included. A parent that is off takes its sub-menu pages with it; the home page and addresses no menu item links to are never switched off.
- **SEO settings** (Site settings): title ending (for example `| Shanta Holdings`, not doubled when the title already has the name), default meta description, default share image, X handle, Google and Bing verification, robots.txt. Every page uses one helper (`pageMeta`) for title, description, canonical, Open Graph and Twitter card; pages without a share image use the default one.
- **JSON-LD**: Organization + WebSite with SearchAction (site-wide); BreadcrumbList on all inner pages; ApartmentComplex / Place with geo on projects; NewsArticle; JobPosting; CollectionPage + ItemList on location pages; RealEstateAgent / LocalBusiness on Contact (from Site settings).
- **Location landing pages**: `/projects/location/{slug}` ("Projects in Gulshan"), indexable, in the sitemap.
- **Analytics**: GTM, GA4, Meta Pixel and Clarity load only when an ID is set in Site settings (format checked; `afterInteractive`, Clarity `lazyOnload`). Events `form_submit` (form key) and `whatsapp_click` go to dataLayer / gtag; Meta gets `Lead` on form submit.
- **Error pages**: styled 404, 500 (`error.tsx`) and a last-resort `global-error.tsx`.
- **Performance and accessibility**: Home explore videos are requested only when near the screen (mobile Home 52 to 85); the Projects list keeps its height while loading (layout shift 0.29 to 0); a few greys darkened for contrast; the home marquee uses a valid ARIA role; descriptions built from rich text keep a space between paragraphs; alt text that is only a file name is ignored (decorative images have empty alt).
- **Lighthouse (desktop, local production build)**: Home 94 / SEO 100 / A11y 97; Project 99 / 100 / 97; News 100 / 100 / 95; Projects list 99 / 100 / 96. Mobile: Home 85, Project 83. `frontend/lighthouserc.json` + `npm run lighthouse` run it again with Lighthouse CI.
- **Design match pass (hero)**: home headline is now the same vector lettering as the reference (as wide as the picture, words fade in one after the other); the slide change is a WebGL "glass slat" refraction (120 slats, about 1 s, every 4.5 s) instead of the old wide strips; the marquee text is outline-only at the reference size; on page load the words fade in, then the header slides down and the picture opens from the middle to both sides (no logo overlay on the home page). Still to compare in a later pass: featured-projects wipe, explore slider, video caption + mute button, project-page sliders.
- **Design match pass (stats)**: "Witness, As We Transform Your Land to a Landmark" now has the reference layout (left numbers right-aligned, right numbers left-aligned, big centre building picture) and the picture rises into place while the section scrolls past, cut off by the section bottom, so it looks like it grows from small to big. The numbers show without thousand commas (1500+), as on the reference. The heading text appears letter by letter in random order while scrolling (starts when the heading is near the bottom of the screen, done when it is about 40% up), same as the reference; heading size 70px at 1854px width like the reference.
- **Design match pass (businesses)**: business cards now react to the mouse like the reference: on hover the dark panel grows over the whole picture, the "+" fades out and the company links (with a small arrow) slide in (Financial Services shows Shanta Securities, Shanta Asset Management, Shanta Equity). Touch and keyboard still work through the "+" button. BUSINESSES title is two layers like the original: solid letters behind the pictures, white outline in front. The row now moves one card per arrow click (0.3 s) and goes round and round without an end, can also be swiped or dragged, and starts with Financial Services, same as the original. The title slides in from the left the first time it comes into view. Card shape 400 x 492 and arrow spacing match the original.
- **Design match pass (intro, word line, video)**: the long line "Prime Locations . Leading Consultants . ..." is now two layers centred on the top edge of the video (dark letters behind the video, thin white outline in front) and it slides left with the scroll, 0.525 px per px, not on a timer. The small night picture floats up faster than the page after it passes the middle of the screen, and the video rises into place (slowing as it arrives) with the word line riding on it. All three stay still when the visitor asks for reduced motion. Sizes and gaps of the intro block (text column, 21.5%-wide picture overlapping the video corner, video 72.8% wide straight under the text) were measured on the original and match it to the pixel at 1854px width; an earlier version had them too far apart.
- **Design match pass (featured projects slider)**: rebuilt from measurements on the original. Height 80% of the screen, even 40% dark layer (no side gradient), text block and controls at the original positions and sizes (they scale with the page width). Slide change: the new picture rises from below while it slowly zooms out, the old one slides up and is cut off from the bottom (1.3 s); the words fade out, change, fade in; the small video box (500 x 300, inside the section, bottom right) slides sideways to the next one. The dashes are short bars; the active one fills over 8 s and then the next project comes. No pause on hover (the original does not pause). Still to check against the original: what the "View Project" dot does on hover.
- **Design match pass (explore slider)**: rebuilt as the original's 3D-style row: the middle card is 895 x 553 (at 1839px wide), the cards on each side get 8% smaller and move closer together with every step, and the row goes round without an end. It moves by itself every 3 seconds (0.85 s slide, only while the section is on screen) and on arrow click; clicking a side card brings it to the middle. The card name sits on the bottom edge of the picture (solid letters behind, thin outline in front). The whole row rises into place while the section scrolls into view. Sizes of title, gaps and arrows match the original.
- **Design match pass (video sound button)**: the home video block now has the original's round 64 px sound button at the bottom right (47 px from the right edge, 35 px from the bottom, thin white outline, slash over the speaker while muted). Click turns the sound on or off (works for a local mp4 and for the Vimeo fallback), a light fill shows on hover, and it has a keyboard focus ring and a spoken label. The caption ("Some places transcend...") and the Shanta logo are part of the video itself, as in the original, so nothing else was needed.
- **Design match pass (news sliders)**: the news post page now has the original's two sliders. (1) Photo row under the text: 3.5 pictures at a time, all cropped to the same 351 x 198 shape with 40 px gaps, one picture per click, 48 px round arrows underneath (20 px below the pictures), arrows turn half-faded at the two ends, moves by itself every 5 seconds until the visitor clicks, swipes or tabs into it. (2) New "NEXT NEWS & EVENTS" slider at the bottom (under the share bar): bold 20 px heading with the arrows on the right and a thin line under, three cards at a time on wide screens (two on laptops, one on phones, 40/30/20 px gaps), each card has the picture with a dark film (gets darker on hover), a small plus circle, the big date number half over the picture (solid dark behind, white outline in front), month, and the title on a beige card. It shows the posts just newer than this one first, then older ones. Also fixed: the main picture of a post is now cropped to the original's 1329 x 749 shape (before it showed the full tall photo), the share bar has the line below it like the original, and September now reads Sep (was Sept).
- **Design match pass (project page sliders, Platinum layout such as Magnus)**: three sliders rebuilt like the original. (1) Features & Amenities: one 946 x 534 picture at a time (no peeking neighbour), slides sideways with a 2 second glide, goes round without an end, moves by itself every 5 seconds until the visitor uses it; "1 / 4" counter and two 48 px round arrows sit to the right of the picture. The heading is 70 px with solid dark letters behind the picture and a white outline in front of it, half over the top edge of the picture. The sage band now starts 174 px below the top of the picture. (2) Gallery: full-width pictures (1854 x 1059 shape) that swap instantly (no slide), loops, round 64 px arrows on the picture 37 px from each side, "MAGNUS" 80 px title centred on the top edge of the picture (solid behind, outline in front). Only the shown picture and its two neighbours are loaded, so 30 photos do not all download. (3) Explore More Projects: three square cards at a time (30 px gaps), the row runs to the right edge of the screen, card text sits bottom left (30 px bold name, 16 px address) over a dark fade that covers the whole card, bare 41 x 22 arrows under the row at the left, 1 second slide, moves every 10 seconds, heading 50 px. Other layouts (Residential, Commercial) still use the older slider; not checked against the original yet.
- **Design match pass ("View Project" hover circle)**: moving the mouse over a project card now shows the original's round olive label that follows the mouse: 110 px circle, the site's olive colour at about two thirds strength with a 5 px blur behind it, white 16 px text, centred on the mouse and trailing it a little, grows in and fades in over 0.3 s (starts at half size). The text is "View Details" on the project list pages and "View Project" on the Explore More Projects cards (same as the original). One shared component (CursorCircle) in the layout; any element with a data-cursor attribute shows the circle with that text. Mouse only: nothing on touch screens, and no trailing/zoom when the visitor asked for less motion. The home page has no such circle in the original, so none is added there.
- **Design match pass (news list cards and header)**: the News & Events list now matches the original. Cards: 3 per row, 48 px between columns and 49 px between rows, picture in 16:9 shape with the dark film (darker on hover), big date number half over the picture (solid behind, white outline in front), month and a small round-edged "News / Event" tag on the same line, title 20 px medium on a light beige card (rows stretch to the tallest card, so a 3-line title makes the whole row taller, same as the original). Before, the picture was 3:2, the number was thinner and the card colour/spacing were different. Header: title 101 px medium at 200 px from the top, "Stay updated with us" 25 px on the right, filter pills 54 px high with 20 px gaps (active pill dark with beige text). The list card and the "next news" slider card now share the same drawing code.
- **Design match pass (news post page: header, text, share bar)**: positions now match the original to the pixel (measured at 1839 px wide): Back link at 148 px (16 px text), "News & Event" label at 210, title 30 px medium at 242, date line at 307 with a thin line under it, the main picture at 410. Text under the picture: 18 px with 1.5 line height (was 16 px / 1.75), headings (the Source / Date / title lines) 30 px medium, paragraphs have no extra gap (the original spaces them with its own blank lines; an empty paragraph made in the admin editor shows as one blank line), links in the lighter olive, the divider line is the browser-style grey rule, 50 px of space and a thin line between picture and text. Share bar: 116 px tall, "Share:" label and three 52 px round icons 15 px apart, lines above and below, 236 px below the photo row; the Next News heading follows 98 px under it and the cards start 50 px under the heading line. Known difference: our footer is taller (255 px, the original 201 px); not touched here.
- **Design match pass (footer)**: footer is now 201 px tall like the original (it was 255 px): contact lines 20.6 px medium, 37 px apart, each ending with a small up-right arrow and the whole line is a phone / mail link; copyright line at the bottom left (the admin footer text, if any, follows after a thin "|"); right side: "Address" 20.6 px regular, address 16 px in two lines, five 40 px round social icons 16 px apart in the lighter olive. All sizes scale with the page width. Not copied on purpose: the original's "Made By" logo of its web agency; put your own credit in Admin > Site settings > Footer text if wanted.
- **Design match pass (MENU toggle and slide-in menu)**: copied from the original. The right panel (520 px wide, full width under 577 px) slides in from the right in 0.8 s (fast start, soft stop) and slides out in 0.45 s; the page behind is no longer dimmed (it was 70% black); clicking outside still closes it. The main list lines (Home, About Shanta, Projects, Life At Shanta, Careers, News & Events, Contact Us, Privacy Policy) start 250 px to the right and slide left into place over about 1 s, each one 50 ms after the one above (the search bar stays still), exactly measured from the original; then "Follow Us" and the five round social icons rise 50 px into place last (starts 0.7 s, takes 0.9 s). Sizes copied: search bar 59 px high with the magnifier inside, grey placeholder and a line that shows only on focus; menu items 25 px medium, 66 px apart, hover only turns olive (no nudge); sub menu (About / Projects / Contact): title 25 px olive, links 21 px medium indented 16 px, 59 px apart; going in, the main list slides out to the right and the sub list comes from the left (0.5 s), Back does the reverse. "BACK" and "CLOSE x" are 14 px capitals (small 6 px arrow, 16 px x); on phones only the x shows. Social icons 20 px apart, bottom of the panel 40 px from the edge. If the screen is short the panel scrolls instead of overlapping.
- **Design match pass (About Shanta pages, first image, loaders)**: checked all 7 About pages against the original: every page has the same sections in the same order (Our Story 6, Our Team 5, Why Shanta 4, Our Businesses 2, Our Clients 2, EHS 5, CSR 3 including the top picture), nothing missing. Top picture copied: page opens with the big capital title half over the picture (solid copy behind the picture, thin white outline copy in front), picture has a light 30% dark film; on arrival the picture opens from the middle to both sides (0.7 s, after a short 0.4 s wait); while scrolling, the title lifts away faster than the page and the picture opens from the 7% side cuts to full width (numbers measured from the original); the header fades in with it. Loaders: the original shows a full screen cover (page background + a small 100 px logo that fills with olive) every time a visitor goes to another page, for as long as the page takes to load; we now do the same (RouteLoader, appears when a link is clicked, goes when the new page is there) and the first loader (when the site is opened or refreshed) uses the same image. The loader image is set in Admin > Site settings > Theme > "Loader image" (GIF, PNG, WebP, SVG; shown at 100 x 100 px); if empty, the default olive-fill GIF (public/img/loader.gif) is used. The same loader image is also used inside buttons and lists (the original has a small olive spinner there): the Submit / Apply buttons of all forms show it while sending, the news list shows it (60 px) while more news loads, the projects "Load more" link shows it while the next projects come, the project filters show it over the dimmed grid, and the project page placeholder shows it while loading. Change the image once in the admin and all of these change. The home page keeps its headline as its loader.
- **Admin dashboard (date range and more numbers)**: at the top right of the Dashboard there is now a date range button (Today, Yesterday, Last 7 / 30 days, This month, Last month, This quarter, This year, All time, or a custom From - To). Every number, chart and list on the page follows it. Number cards now compare with the period right before (up / down %, green or red) and show a small graph. Sales / admins see: New leads, Won, Lost, Win rate, Open leads, Follow-ups due; a Leads over time line chart (day / week / month steps by period length); Pipeline by status, Lead types, Top projects by leads; Sales team table (leads received, won, lost, win rate, open per person; managers and admins only); Latest leads table; Follow-ups due. Admins also see: Form submissions, Job applications, New customers, Projects on the website (sold out / featured), News published, Open jobs; Job applications table; Projects by status chart. Sales agents still see only their own leads. Welcome box removed; profile menu is in the sidebar; sidebar can collapse to icons; admin pages use the full width.
- **Phase 10 re-check (2026-12-10)**: production build run again. Home, project, news, list, About, Contact and Careers pages each have one `<h1>`, title, canonical, Open Graph, Twitter card and the right JSON-LD; images all have an alt attribute (empty = decorative); sitemap index + 5 sitemaps open (pages 20, projects 95, news 69, locations 15 links, jobs empty until a job is open); robots.txt correct; wrong addresses give real 404; a redirect added in the database answered 301 and went away when deleted; Lighthouse desktop Home 95 / 97 / 100 / 100, Project 99 / 97 / 96 / 100, News 99 / 95 / 100 / 100 (performance / accessibility / best practices / SEO). Fixed one thing: some imported project and news meta descriptions were very long (up to about 1,000 characters with line breaks, 10 posts were over 170); the meta and share descriptions are now one line, at most about 160 characters, cut at a word.
- **Admin web addresses (slugs)**: in every form that has one (project, news post, job, job department, page, team member, location, project status) the address is now made from the name / title automatically while a new record is created, and keeps following the name until the person types in the address field by hand; after that it is left alone. The address field is tidied when you leave it ("My Page!" becomes "my-page"). Editing an existing record never changes its address by itself. Shared code: `backend/app/Filament/Support/Slug.php`.
- **Project status and Location edits now reach the website**: saving or deleting a Project status or a Location clears the website cache (before, the old name stayed in the filters and on cards until the cache expired). A new Project status is added to the site menu under Projects automatically (a status other than Ongoing / Upcoming / Completed opens `/projects?status=its-slug`, the project list filtered by that status); renaming a status renames its menu link (a label you edited by hand in Admin > Menu is left alone); deleting a status removes its menu link. Code: `backend/app/Models/ProjectStatus.php`, `Location.php`.
- **New project page is never empty**: a project made in the admin has no sections yet, and its page used to show nothing but the footer. Now (1) a new project in Admin starts with a Hero banner and an "At a glance" section already added (fill them in or remove them), and (2) the website shows a default top for any project with no hero or no at-a-glance section: the name, the card picture, the area, the status and the description. Code: `ProjectPage.tsx`, `ProjectForm.php` (Page content builder default).
- **Footer no longer jumps to the top while a page loads**: going from one page to another (for example About Shanta > Our Story to Our Team) showed an empty page for about 0.3 s with the footer at the top, then the content pushed it down. Cause: the page content loads a moment after the address changes, and the stand-in shown meanwhile was empty (About pages, Careers and News headers) or too short (job and news detail). Measured in the browser before: footer at 0 px for about 320 ms. Now every such page shows a full-screen-height stand-in with the loader image (`.page-fallback` in `globals.css`), so the footer stays below the screen (871 px) and the same loader image keeps spinning until the content is there.
- **Loader image: no more jump or squashing**: with a custom Loader image (checked with a 900 x 512 PNG) the loader sat in a different place and shape at each step: first loader and route loader squeezed the picture into a 100 x 100 square, and the stand-in shown while a page loads (a background at 40% height) was a few pixels higher, so the picture jumped. Now every loader shows the picture inside a 100 x 100 box without stretching (`object-fit: contain`), and the page stand-in uses the same full-screen cover and the same box in the middle of the screen as the route loader (measured in the browser: centre 920, 452 at every step, 100 x 100, no movement). The loader picture is also preloaded in the page head so it is on screen the moment it is needed. A square image still looks best.
- **Favicon from the admin now shows**: the project still had the default Next.js icon file (`src/app/favicon.ico`) which the browser picked before the admin favicon (the page had two icon links, the default one first). The default file moved to `public/favicon.ico` (only used when no favicon is set in Admin > Site settings > Theme), and the admin favicon is now written as the icon, shortcut icon and Apple touch icon with its file type. Browsers keep favicons in a strong cache: after changing it, close the tab and open again, or hard refresh (Ctrl+Shift+R). A square PNG of 192 x 192 px or more (or an SVG / ICO) is best.
- **Jobs: why a job does not show, and the Careers filter**: a job is on the website only when Open is on AND its deadline has not passed AND its publish date has come. All 7 imported jobs have deadlines in 2025 or early 2026 (today is 8 Dec 2026), so switching Open on changed nothing and the page said "No Jobs Available". Admin > Jobs now has an "On website" badge (Visible / Hidden / Deadline passed / Scheduled, with the reason on hover), a deadline that has passed is shown in red, switching Open on for a job whose deadline passed shows a warning that it is still hidden and why, and the job form shows "On the website now" live and says that the deadline hides the job even when Open is on. Careers "Filter by Department" list: thin dark scroll bar in the list colour instead of the browser's white one (also on the Projects filters), mouse wheel scrolls the list and not the page, and near the bottom of the screen the list opens upwards instead of running off the screen.
- Tests: 62 pass (15 new in Phase10Test).
- Left for later: per-image alt text editing in admin (alt now comes from the page, project or news title); the white MENU / LIGHT labels over a hero image are flagged by Lighthouse for contrast (they sit on the photo); accent colour text on cream is 3.5:1 (brand colour, change it in Site settings if the owner wants); heading levels inside imported news bodies. In production the image host must be public (the local `NEXT_IMAGE_ALLOW_LOCAL=1` switch is for testing only).

**Tasks:** everything in section 8.1: per-page meta and OG, JSON-LD, sitemap, robots, redirect manager, canonical URLs, image alt text, Lighthouse CI, Core Web Vitals tuning, accessibility pass, analytics events, 404/500 pages.

**Owner check**
- View page source of Home, a project, and a news post: real content in the HTML, one `<h1>`, title and description correct.
- `/sitemap.xml` and `/robots.txt` open.
- Lighthouse (Chrome DevTools) on Home and a project: SEO 95+, Performance 90+ on desktop.
- Add a redirect in admin and test it.
- Paste a project link into a social preview tool: image and title show.

---

### After Phase 10 (2026-12-10 to 2026-12-14)

Work done after the phase list above, in the order it was done. The after-deploy check list for the newer features is in `backend/server-diploy.md`.

- **Images**: quality and `sizes` set per component (Pic, home sections, featured projects, hero, stats), team photos fall back when a picture is missing, and the image size rules for the owner are written in `image-size.md`. Home hero and intro: the parallax code was replaced by one motion component (`HomeIntroMotion`).
- **Home "Businesses" row** (OUR SERVICES): the row now drifts left by itself and never ends (0.22 cards a second). It stops while the mouse is over it, while a card has keyboard focus, and while a "+" popup is open; arrows and swipe still move one card.
- **Spam trap**: the hidden field of every website form is sent as `hp_check` (a neutral name, so browser autofill does not fill it). A filled trap is dropped and written to the log as a warning (form, IP, browser), for the contact, project inquiry and job application forms.
- **Admin: Pages > New page**. A page made in the admin (for example Privacy Policy) is a normal page of type "basic". The form asks for a title, the web address (made from the title, editable), where it shows in the menu, Published, and then the sections (at least one section that is shown). **Show in menu** is a searchable list: main menu items in bold, sub-menu items normal and indented, and a search box. The choices are: *Choose* (must pick), *Not in the menu*, *Main menu (top level)*, *Under "X" (sub-menu)*, and *Use the menu item "X"* for an item that exists but has no page yet (its link is set to the new page). The form makes the menu item itself, in the main menu, at the end of its list, with the page title or the label typed in "Menu label". A second menu item for the same address is refused. Deleting a page removes its menu item (an item with a sub-menu stays as a heading without a link). Addresses of built-in pages (`projects`, `career`, `news-events`, `api`, `admin`, `brochure` ...) cannot be used. Roles that existed before need **Pages: Create / Delete** ticked on `/admin/roles`.
- **Admin: a page whose sections are all switched off** (the switch is now called "Hide this section on the website") would show "not found" on the site. The form refuses to save it, and the Pages list shows a **No section** badge for such a page, so it is easy to find.
- **Admin: Add section picker** (all builders: Home, Project, News, CMS pages): the flat drop-down is now a panel of tiles (icon, name, one line of what it is), two columns, with a search box when there are more than 6 sections. Arrow keys move between tiles, Enter adds the first match, Esc closes. The panel stays inside the screen (opens upwards when there is no room below). A section that may be used once shows "Already added" after it is added.
- **Brochure** (Site settings > **Brochure** tab): upload a PDF (up to 20 MB; stored in `storage/app/public/documents`) and, if wanted, a button name (default "Brochure"). Two independent switches under "Where it shows": **Show in the top bar (header)** and **Show in the slide-out menu (sidebar)**; both are on until the owner switches one off, and any of the four combinations works. Header: a round-edged button left of LIGHT / MENU (on phones the words LIGHT / DARK are hidden to make room). Sidebar: a link at the end of the main list. Both open **`/brochure`**: the browser's own PDF reader in the page, **Open in new tab** and **Download PDF** (the file is sent as an attachment named after the site, for example `pilestone-brochure.pdf`). With both switches off the page still opens for anyone with the link; **Remove** the PDF and save to close it (no button, `/brochure` is 404). Only a PDF in the `documents` folder can be used. On phones whose browser cannot show a PDF inside a page, a short note offers "Open it" and "download it".
- **Admin small fixes**: the "Convert to customer" button keeps readable text on hover. Checked: a lead sent from a website form shows in Leads and the sidebar Leads badge counts the new ones.
- **Test server**: the project runs on one Ubuntu host, `http://test.residential.lan` (Nginx, PHP 8.3-FPM, Next.js under PM2, queue worker under Supervisor). Step-by-step guide and the after-deploy check list (one line per feature above): `backend/server-diploy.md`. A plain "Server Error" with nothing in `storage/logs/laravel.log` was a log file owned by `root` (made by an `artisan` command run as root) that PHP-FPM could not write; the guide now lists the fix (`chown` of `storage` and `bootstrap/cache` to `www-data`).
- Tests: 564 pass (new: `PagesTest` for New page, `BrochureTest` for the Brochure).

---

### Phase 11: Deploy

**Tasks:** server setup (Nginx, PHP-FPM, Node/PM2 or Vercel), domain, SSL, production `.env`, queue worker, scheduler, backups, error monitoring, final smoke test.

**Owner check:** open the live domain, click through every menu item, submit one test lead, log in to admin, confirm a backup file exists.

**Backend deploy guide:** written in `backend/server-diploy.md` (server needs, `.env` production values, migrate + seed, `storage:link`, optimize, queue worker under Supervisor, scheduler cron, Nginx + HTTPS, admin hardening, frontend link, backups, update steps, after-deploy check list, common problems).

**Deploy files added:** `TRUSTED_PROXIES` setting in `backend/bootstrap/app.php` + `backend/.env.example` (needed when HTTPS ends at Cloudflare / a load balancer); `frontend/.env.production.example`; `frontend/ecosystem.config.js` (PM2 start file). The test server (`http://test.residential.lan`) is deployed with them; the live domain, SSL and backups are still to do.

---

### Phase 12: Later (out of scope now)

Units and bookings, payments, reports, Bangla language switch.

---

## 10. Decisions and remaining small items

Decided:
1. Branding, colours, fonts, images, text: copy from Shanta exactly (owner edits later in admin). Not a blocker.
2. Anything unused: owner removes or hides in admin.
3. Admin UI: **Filament** (default, because owner wants everything editable and did not ask for a custom admin).
4. Hero effect: rebuild the vertical-slice distortion transition (WebGL/canvas). Fallback crossfade only if it hurts performance.

Still small, assume defaults unless the owner says otherwise:
- Languages: English first. News has Bangla posts, so UTF-8 and a Bangla-capable fallback font are needed from day one. Full EN/BN switch is phase 2.
- Hosting: Next.js on Vercel or the VPS, Laravel on the VPS.
- CRM at launch: leads, activities, tasks, dashboard. Units/bookings later.
- Notifications: email at launch.
- Captured since the first draft: all 8 team bios (summarised above), Careers departments, Our Businesses companies, amenity icon format. The import command in section 11 pulls the full text and the SVG/image files.
- Still not captured: the tail of Mayesha Khondoker's bio (it scrolls), Managing Director and CEO full text (already on the page, imported as-is), job detail and application form (no openings exist to inspect, so we design them), news posts older than Feb 2026.

---

## 11. Next step

Start **Phase 0**. After each phase I stop, report, and wait for the owner's OK before the next one (see section 9).
