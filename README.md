# Residential: Real Estate Website + CRM

Public site (Next.js) + Laravel API, admin and CRM (custom Laravel admin, no Filament). Full plan: [project-plan.md](project-plan.md).

| Part | Folder | URL |
|---|---|---|
| Public site | `frontend/` (Next.js 16, Tailwind 4) | http://localhost:3000 |
| Admin / CRM | `backend/` (Laravel 12, PHP 8.2, custom admin) | http://localhost:8000/admin |
| API | `backend/` | http://localhost:8000/api/v1/ping, /api/v1/layout |
| Old admin (Filament 5) | `backend-old/` | kept for reference, same database and same API; not needed to run the site |

How the backend is built (one place per job, how to add a resource, tests): [backend/README.md](backend/README.md). Server setup: [backend/server-diploy.md](backend/server-diploy.md).

## Run locally

```bash
# terminal 1: backend
cd backend
composer install            # first time only
cp .env.example .env        # first time only
php artisan key:generate    # first time only
php artisan migrate --seed
php artisan storage:link
php artisan shanta:import        # content + ~2,133 images (1.4 GB, resumable); --skip-images to skip downloads
php artisan shanta:import-icons  # 57 amenity SVG icons
php artisan projects:canonicalize && php artisan projects:fix-coords
php artisan home:canonicalize --download   # home blocks + 11 videos (about 20 MB)
php artisan pages:canonicalize             # About / Life at Shanta page blocks (safe to run again)
php artisan news:canonicalize              # news photo sliders (safe to run again)
php artisan forms:install                  # Contact / Landowners / Clients forms (safe to run again)
php artisan serve --host=127.0.0.1 --port=8000

# terminal 2: frontend
cd frontend
npm install                 # first time only
cp .env.example .env.local  # first time only (REVALIDATE_SECRET must match backend/.env)
npm run dev
```

Admin login: the seeder creates the Super Admin and the 5 roles. Email and password are fixed in `backend/database/seeders/SuperAdminSeeder.php` (nothing in `.env`). The user is created once: seeding again does not reset a password you changed in /admin.

## CRM

Sales Agent users get leads in turn (round-robin). Follow-up reminders need the Laravel scheduler: add `* * * * * cd /path/to/backend && php artisan schedule:run` to cron. Create agents in Admin > Users with the role Sales Agent.

## SEO

- `/sitemap.xml` (index), `/sitemaps/*.xml`, `/robots.txt`: built by the Next.js site from the Laravel API (`/api/v1/seo/*`). Edit the robots text and the default title, description and share image in Admin > Site settings > Analytics & SEO.
- Redirects: Admin > Redirects. Slug changes add a 301 by themselves. The Next.js `src/proxy.ts` applies them and answers unknown addresses with a real 404.
- Set `NEXT_PUBLIC_SITE_URL` to the real https address before building (canonical links, sitemap, Open Graph use it).
- Lighthouse: `cd frontend && npm run lighthouse` (needs the API running; add `NEXT_IMAGE_ALLOW_LOCAL=1` only for local tests).

## Requirements

PHP 8.2+, Composer 2, Node 20+, MySQL 8 (db `pilestonebd`, set in `backend/.env`), Redis 7 (cache and queue, via predis).

## Notes

- Contact forms: optional spam captcha. Set `TURNSTILE_SECRET` (backend/.env) and `NEXT_PUBLIC_TURNSTILE_SITE_KEY` (frontend/.env.local) to turn on Cloudflare Turnstile.

- Fonts: Avenir (Roman, Medium, Black) in `frontend/src/app/fonts/`.
- Design tokens live in `frontend/src/app/globals.css` for now; later phases load them from the API.
