# Backend deploy guide (Laravel 12 + Filament 5 admin / CRM)

This folder is the **API + admin panel + CRM**. The public website is the separate Next.js app in `../frontend`.

- Admin / dashboard: `https://<api-domain>/admin` (Filament)
- API: `https://<api-domain>/api/v1/...` (the Next.js server calls it, the browser does not)
- Health check: `https://<api-domain>/up`
- Uploaded images: `https://<api-domain>/storage/...` (public disk)

Recommended domains: `admin.example.com` (or `api.example.com`) for this backend, `example.com` for the Next.js site.

---

## 1. Server requirements

| Need | Notes |
|---|---|
| Ubuntu 22.04 / 24.04 VPS (2 GB RAM minimum) | |
| PHP **8.2+** with php-fpm | extensions: `bcmath ctype curl dom exif fileinfo gd intl mbstring openssl pdo_mysql redis tokenizer xml zip` |
| MySQL 8 (or MariaDB 10.6+) | database + a dedicated user, not root |
| Redis | queue and cache use Redis (`QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`) |
| Nginx (or Apache) | document root must be `backend/public` |
| Supervisor | keeps the queue worker alive |
| Composer 2 | |
| Certbot / HTTPS | Filament login uses cookies, HTTPS is required in production |
| Node.js | NOT needed here (Filament ships its own built assets). Only the frontend needs Node. |

Important PHP extensions for Filament: **intl** (number/date formatting), **gd + exif + fileinfo** (image upload / media library), **zip**, **mbstring**.

```bash
sudo apt install php8.2-fpm php8.2-cli php8.2-mysql php8.2-redis php8.2-gd php8.2-intl \
  php8.2-mbstring php8.2-xml php8.2-zip php8.2-curl php8.2-bcmath \
  nginx mysql-server redis-server supervisor composer certbot python3-certbot-nginx
```

PHP limits (`/etc/php/8.2/fpm/php.ini`): admin uploads images and videos, raise them.

```ini
upload_max_filesize = 64M
post_max_size       = 64M
memory_limit        = 512M
max_execution_time  = 120
opcache.enable      = 1
```

Nginx also needs `client_max_body_size 64M;` (see section 8).

---

## 2. Get the code on the server

```bash
sudo mkdir -p /var/www/residential && sudo chown $USER:www-data /var/www/residential
cd /var/www/residential
git clone <repo-url> .            # or upload the zip
cd backend
composer install --no-dev --optimize-autoloader
```

---

## 3. Database

```sql
CREATE DATABASE residential CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'residential'@'localhost' IDENTIFIED BY '<strong-password>';
GRANT ALL PRIVILEGES ON residential.* TO 'residential'@'localhost';
FLUSH PRIVILEGES;
```

To move the current local data (content, images already imported) instead of re-importing:

```bash
# local
mysqldump residential > residential.sql
rsync -av backend/storage/app/public/ user@server:/var/www/residential/backend/storage/app/public/
# server
mysql residential < residential.sql
```

Starting fresh instead: run the migrations + seeders (section 5) and the import commands (section 9).

---

## 4. `.env` (production)

`cp .env.example .env`, then `php artisan key:generate`. Values that MUST change:

```dotenv
APP_NAME="Shanta Holdings"
APP_ENV=production
APP_DEBUG=false                 # never true in production (leaks secrets in error pages)
APP_URL=https://admin.example.com
APP_LOCALE=en

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=residential
DB_USERNAME=residential
DB_PASSWORD=<strong-password>

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true      # cookies only over HTTPS
SESSION_DOMAIN=null
FILESYSTEM_DISK=local           # uploads use the "public" disk, see storage:link
QUEUE_CONNECTION=redis
CACHE_STORE=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Real email (inquiry notifications, follow-up reminders). MAIL_MAILER=log sends nothing.
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=no-reply@example.com
MAIL_FROM_NAME="${APP_NAME}"

# First admin user (used only by the seeder, see section 5)
ADMIN_NAME="Super Admin"
ADMIN_EMAIL=owner@example.com
ADMIN_PASSWORD=<long-random-password>     # default is "change-me", never deploy with it

# Link to the Next.js site (must match frontend env)
FRONTEND_URL=https://example.com
REVALIDATE_SECRET=<long-random-string>     # same value as REVALIDATE_SECRET in frontend/.env.production

# Optional: Cloudflare Turnstile spam check (when empty, the check is skipped)
TURNSTILE_SECRET=
```

Generate a secret: `openssl rand -hex 32`.

---

## 5. First-time setup commands

```bash
cd /var/www/residential/backend
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force              # creates the 4 roles + admin user from ADMIN_* (DatabaseSeeder, SiteDefaultsSeeder)
php artisan storage:link                 # public/storage -> storage/app/public (required, all images use /storage/...)
php artisan forms:install                # Contact / Landowners / Clients forms (safe to re-run)

sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

Roles created: **Super Admin, Admin, Sales Manager, Sales Agent**. The CRM dashboard shows different widgets per role (team widgets, site stats and applications are admin only).

### Filament-specific optimisation (every deploy)

```bash
php artisan filament:optimize      # caches Filament components + Blade icons (faster admin)
php artisan optimize               # caches config, routes, views, events
```

`filament:optimize` = `filament:cache-components` + `icons:cache`. Undo with `php artisan filament:optimize-clear` and `php artisan optimize:clear`.
If you ever change `.env` after `optimize`, run `php artisan optimize` again, cached config ignores `.env` changes.

---

## 6. Queue worker (Supervisor)

Queue is Redis. Without a worker, queued jobs (mail, notifications) never run.

`/etc/supervisor/conf.d/residential-worker.conf`

```ini
[program:residential-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/residential/backend/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/residential/backend/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start residential-worker:*
```

After every deploy: `php artisan queue:restart` (worker reloads the new code).

---

## 7. Scheduler (cron)

`routes/console.php` schedules `crm:remind` every 5 minutes (follow-up reminders for leads). One cron line runs all scheduled tasks:

```bash
sudo crontab -u www-data -e
* * * * * cd /var/www/residential/backend && php artisan schedule:run >> /dev/null 2>&1
```

Check: `php artisan schedule:list`.

---

## 8. Nginx

`/etc/nginx/sites-available/residential-backend`

```nginx
server {
    listen 80;
    server_name admin.example.com;
    root /var/www/residential/backend/public;
    index index.php;

    client_max_body_size 64M;      # admin image / video uploads

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # uploaded images are static, cache them hard
    location /storage/ {
        expires 30d;
        add_header Cache-Control "public";
        try_files $uri =404;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/residential-backend /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d admin.example.com
```

If a proxy / Cloudflare / load balancer sits in front of nginx (HTTPS ends there), Laravel must trust it or Filament generates `http://` URLs and login/redirects break. `bootstrap/app.php` already supports this, just set in `.env`:

```dotenv
TRUSTED_PROXIES=*          # or a comma list of proxy IPs: 10.0.0.5,10.0.0.6
```

then `php artisan optimize`. Leave it empty when nginx itself ends HTTPS on the same server.

Never expose `.env`, `storage/` (except `public/storage`) or `vendor/` — document root is `public` only.

---

## 9. Content

Either import the local database + `storage/app/public` (section 3), or re-run the importers on the server:

```bash
php artisan shanta:import                 # content + ~2,133 images (1.4 GB, resumable)
php artisan shanta:import-icons           # amenity SVG icons
php artisan projects:canonicalize && php artisan projects:fix-coords
php artisan home:canonicalize --download
php artisan pages:canonicalize
php artisan news:canonicalize
```

Then in `/admin` -> Site Settings: logo (light/dark), loader image, social links, SEO defaults, contact info.

---

## 10. Admin panel (Filament) hardening

1. **Change the admin password** immediately after the first login (profile is in the sidebar). The seeder default is `change-me`.
2. `User::canAccessPanel()` currently returns **true for every user**. That is fine while only staff have accounts. Never create public/customer users in the `users` table, or restrict it:
   ```php
   public function canAccessPanel(Panel $panel): bool
   {
       return $this->hasAnyRole(['Super Admin', 'Admin', 'Sales Manager', 'Sales Agent']);
   }
   ```
3. Give each staff member their own user + the lowest role they need. Sales Agent sees only own leads.
4. Login is rate limited by Filament. For extra safety put `/admin` behind an IP allow-list in nginx or Cloudflare Access, and/or add 2FA (Filament MFA: `->multiFactorAuthentication(AppAuthentication::make())` in `AdminPanelProvider`).
5. Keep `APP_DEBUG=false`, otherwise error pages leak `.env` values.
6. Activity log (spatie/activitylog) records who changed what; check it from the admin.

---

## 11. Connect the frontend

Frontend env (`frontend/.env.production`):

```dotenv
API_URL=https://admin.example.com/api/v1
NEXT_PUBLIC_SITE_URL=https://example.com
REVALIDATE_SECRET=<same as backend>
NEXT_PUBLIC_TURNSTILE_SITE_KEY=
```

- Next.js calls the API **server-side only** (forms go through Next route handlers), so no CORS setup is needed.
- When an admin saves content, Laravel POSTs `FRONTEND_URL/api/revalidate` with header `x-revalidate-secret`. If `FRONTEND_URL` or the secret is wrong, the website will not update after admin edits (stale pages). Test: edit a page in admin, reload the website.
- `next/image` only loads images from the host in `API_URL` under `/storage/**`. API domain must be public over HTTPS.
- Copy `frontend/.env.production.example` to `frontend/.env.production` and fill it in.
- Build with a fresh cache and run with PM2 (`frontend/ecosystem.config.js`):
  ```bash
  cd frontend && rm -rf .next && npm ci && npm run build
  pm2 start ecosystem.config.js && pm2 save && pm2 startup
  ```
- Nginx for the website: `proxy_pass http://127.0.0.1:3000;` with `proxy_set_header Host $host; proxy_set_header X-Forwarded-Proto $scheme;`, then certbot for `example.com`.

---

## 12. Backups

```bash
# nightly DB dump + uploads (cron, as root)
0 2 * * * mysqldump residential | gzip > /backup/residential-$(date +\%F).sql.gz
0 3 * * * rsync -a /var/www/residential/backend/storage/app/public/ /backup/storage/
```

Keep 7–30 days, copy off the server (S3 / another VPS). Test a restore once. `.env` backup stored separately and privately.

---

## 13. Update procedure (every release)

```bash
cd /var/www/residential
php backend/artisan down --retry=60          # optional maintenance page
git pull
cd backend
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan filament:upgrade                 # republish Filament assets after package updates
php artisan filament:optimize
php artisan optimize
php artisan queue:restart
php artisan up
```

Rollback: `git checkout <previous-tag>`, `composer install`, restore DB backup if a migration must be undone.

---

## 14. Verify after deploy

- [ ] `https://admin.example.com/up` returns 200
- [ ] `https://admin.example.com/api/v1/ping` returns JSON, `/api/v1/layout` returns menu + settings
- [ ] `/admin` login works over HTTPS, no mixed-content warnings, dashboard widgets load
- [ ] Upload an image in admin; it opens at `https://admin.example.com/storage/...`
- [ ] Edit a page in admin; the website updates within a few seconds (revalidate works)
- [ ] Submit the Contact form on the website; a lead appears in CRM and the notification mail arrives
- [ ] `php artisan schedule:list` shows `crm:remind`; `supervisorctl status` shows worker RUNNING
- [ ] `storage/logs/laravel-*.log` has no new errors
- [ ] `APP_DEBUG=false`, admin default password changed

---

## 15. Common problems

| Symptom | Cause / fix |
|---|---|
| 500 error, blank page | check `storage/logs/laravel.log`; usually permissions on `storage` / `bootstrap/cache` or missing `APP_KEY` |
| Admin CSS / JS missing (unstyled) | run `php artisan filament:upgrade`; check nginx serves `/css`, `/js` from `public` |
| Images 404 | `php artisan storage:link` not run, or nginx root not `public` |
| Upload fails | `upload_max_filesize` / `post_max_size` / nginx `client_max_body_size` too small |
| Login loops / 419 expired | `APP_URL` wrong, `SESSION_SECURE_COOKIE=true` on plain HTTP, or missing `trustProxies` behind a proxy |
| Config change ignored | cached config, run `php artisan optimize:clear` then `optimize` |
| Emails not sent | `MAIL_MAILER` still `log`, or queue worker not running |
| Website not updating after admin save | `FRONTEND_URL` / `REVALIDATE_SECRET` mismatch, or frontend `/api/revalidate` unreachable |
| Dashboard widgets error `Class "Redis"` | php-redis extension missing, or Redis down |
