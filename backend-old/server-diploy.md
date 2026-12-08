# Server deploy guide (backend + frontend + Nginx), step by step

Whole project on one Ubuntu server:

| Part | What | Runs as | Port |
|---|---|---|---|
| Backend | Laravel 12 + Filament 5 (admin dashboard, CRM, API) in `backend/` | PHP-FPM behind Nginx | socket |
| Frontend | Next.js 16 public website in `frontend/` | Node, kept alive by PM2 | 3000 |
| Nginx | two sites: `admin.example.com` -> backend, `example.com` -> frontend | | 80 / 443 |
| MySQL | database `residential` | | 3306 |
| Redis | queue + cache | | 6379 |
| Supervisor | keeps the queue worker running | | |

- Admin / dashboard: `https://admin.example.com/admin`
- API: `https://admin.example.com/api/v1/...` (only the Next.js server calls it, the browser does not)
- Health check: `https://admin.example.com/up`
- Uploaded images: `https://admin.example.com/storage/...`

Replace `admin.example.com` / `example.com` with your real domains everywhere. Every command is copy-paste. Run them in order.

> Test server without real domains / HTTPS? Follow all steps, but skip Step 12 (certbot), use `http://` URLs, set `SESSION_SECURE_COOKIE=false`, and read "Test server notes" at the end.

---

## Step 0. What you need before starting

- Ubuntu **22.04 or 24.04** server, 2 GB RAM minimum, root or sudo access.
- Two domains (or sub-domains) pointing to the server IP (A record).
- The repo URL (`git clone`) or the project zip.
- SMTP details for real email (optional at first).

**PHP must be 8.2 or newer.** Ubuntu 22.04 ships PHP 8.1, and `composer install` fails with "your php version (8.1.2) does not satisfy that requirement". Step 2 installs PHP 8.3.

---

## Step 1. Update server and make a deploy folder

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y git unzip curl ufw software-properties-common

# firewall: SSH + web only
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
```

---

## Step 2. Install PHP 8.3 + extensions

```bash
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y php8.3-cli php8.3-fpm php8.3-common php8.3-mysql php8.3-redis \
  php8.3-xml php8.3-mbstring php8.3-curl php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath
```

Why these: **xml** gives `ext-dom` (composer needs it), **intl** is used by Filament number/date formatting, **gd** + **zip** for image upload / media library, **redis** for the queue and cache, **mysql** for the database.

Make 8.3 the default CLI and check:

```bash
sudo update-alternatives --set php /usr/bin/php8.3
php -v                                                    # must say 8.3.x
php -m | grep -Ei 'dom|intl|mbstring|xml|zip|gd|bcmath|pdo_mysql|redis'
```

Raise the upload limits (admin uploads images and videos):

```bash
sudo nano /etc/php/8.3/fpm/php.ini
```

Find and change these lines (Ctrl+W searches in nano, Ctrl+O saves, Ctrl+X exits):

```ini
upload_max_filesize = 64M
post_max_size       = 64M
memory_limit        = 512M
max_execution_time  = 120
```

```bash
sudo systemctl enable --now php8.3-fpm
sudo systemctl restart php8.3-fpm
ls /run/php/            # php8.3-fpm.sock must be there
```

---

## Step 3. Install Composer, MySQL, Redis, Nginx, Supervisor

```bash
sudo apt install -y nginx mysql-server redis-server supervisor
sudo systemctl enable --now nginx mysql redis-server supervisor

# Composer 2
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
composer -V
redis-cli ping          # PONG
```

---

## Step 4. Install Node.js 22 + PM2 (for the website)

Next.js 16 needs Node 20.9 or newer.

```bash
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
sudo npm install -g pm2
node -v && npm -v && pm2 -v
```

Node is needed only for the frontend. The backend (Filament) ships its own built CSS/JS, no `npm` there.

---

## Step 5. Create the database

```bash
sudo mysql
```

Inside the MySQL prompt (change the password, keep it for the `.env`):

```sql
CREATE DATABASE residential CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'residential'@'localhost' IDENTIFIED BY 'CHANGE_THIS_STRONG_PASSWORD';
GRANT ALL PRIVILEGES ON residential.* TO 'residential'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Check: `mysql -u residential -p residential -e "select 1"` prints `1`.

If MySQL is on another machine, use that host in `DB_HOST` and create the user for the web server's IP (`'residential'@'<web-server-ip>'`).

---

## Step 6. Get the code

```bash
sudo mkdir -p /var/www/residential
sudo chown -R $USER:www-data /var/www/residential
cd /var/www/residential
git clone <repo-url> .            # or unzip the project here
ls                                # backend  frontend  ...
```

Use branch `main` (or whichever branch holds the code): `git branch --show-current`.

---

## Step 7. Backend (Laravel + Filament)

### 7.1 Install packages

```bash
cd /var/www/residential/backend
composer install --no-dev --optimize-autoloader --no-scripts
```

`--no-scripts` skips the post-install hooks (they boot Laravel and need a working `.env`, Redis and DB). We run them in 7.4.

Do **not** run composer as root ("Do not run Composer as root/super user!"). Use your normal user. If you must: `COMPOSER_ALLOW_SUPERUSER=1 composer install ...`.

### 7.2 `.env`

```bash
cp .env.example .env
nano .env
```

Values to set. **No spaces at the start of a line.** `APP_URL` has **no** `/api/v1`.

```dotenv
APP_NAME="Shanta Holdings"
APP_ENV=production
APP_DEBUG=false                  # never true in production (leaks secrets on error pages)
APP_URL=https://admin.example.com
APP_LOCALE=en

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=residential
DB_USERNAME=residential
DB_PASSWORD=CHANGE_THIS_STRONG_PASSWORD

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true       # cookies only over HTTPS (false on an HTTP test server)
FILESYSTEM_DISK=local            # uploads use the "public" disk, see storage:link
QUEUE_CONNECTION=redis
CACHE_STORE=redis
REDIS_CLIENT=predis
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

# First admin user (used only by the seeder)
ADMIN_NAME="Super Admin"
ADMIN_EMAIL=owner@example.com
ADMIN_PASSWORD=LONG_RANDOM_PASSWORD      # default is "change-me", never deploy with it

# Link to the Next.js site
FRONTEND_URL=https://example.com
REVALIDATE_SECRET=PASTE_RANDOM_VALUE     # SAME value as REVALIDATE_SECRET in the frontend .env.production

# Only when Cloudflare / a load balancer ends HTTPS in front of nginx. Empty if nginx ends HTTPS itself.
TRUSTED_PROXIES=

# Optional Cloudflare Turnstile spam check (empty = skipped)
TURNSTILE_SECRET=
```

Generate secrets (run it twice, one for `ADMIN_PASSWORD`, one for `REVALIDATE_SECRET`):

```bash
openssl rand -hex 32
```

Save in nano: Ctrl+O, Enter, Ctrl+X.

### 7.3 Check Redis and database work

```bash
redis-cli ping
mysql -u residential -p residential -e "select 1"
```

### 7.4 First-time setup commands

```bash
cd /var/www/residential/backend
php artisan key:generate --force
php artisan package:discover --ansi
php artisan filament:upgrade
php artisan migrate --force
php artisan db:seed --force          # 4 roles + admin user from ADMIN_* (DatabaseSeeder, SiteDefaultsSeeder)
php artisan storage:link             # public/storage -> storage/app/public (required, all images use /storage/...)
php artisan forms:install            # Contact / Landowners / Clients forms (safe to re-run)
```

### 7.5 Folder permissions

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

### 7.6 Cache for speed (run after every `.env` change and every deploy)

```bash
php artisan filament:optimize        # caches Filament components + Blade icons (faster admin)
php artisan optimize                 # caches config, routes, views, events
```

Undo: `php artisan filament:optimize-clear` and `php artisan optimize:clear`. Config is cached, so a changed `.env` is ignored until you run `php artisan optimize` again.

Roles created: **Super Admin, Admin, Sales Manager, Sales Agent**. The CRM dashboard shows different widgets per role (team widgets, site stats and applications are admin only).

---

## Step 8. Queue worker (Supervisor)

Queue is Redis. Without a worker, queued jobs (mail, notifications) never run.

```bash
sudo nano /etc/supervisor/conf.d/residential-worker.conf
```

Paste:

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
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status            # residential-worker:residential-worker_00  RUNNING
```

After every deploy: `php artisan queue:restart` (worker reloads the new code).

---

## Step 9. Scheduler (cron)

`routes/console.php` schedules `crm:remind` every 5 minutes (follow-up reminders for leads). One cron line runs all scheduled tasks:

```bash
sudo crontab -u www-data -e
```

Add this line at the bottom, save:

```cron
* * * * * cd /var/www/residential/backend && php artisan schedule:run >> /dev/null 2>&1
```

Check: `php artisan schedule:list` shows `crm:remind`.

---

## Step 10. Frontend (Next.js)

```bash
cd /var/www/residential/frontend
cp .env.production.example .env.production
nano .env.production
```

```dotenv
# public HTTPS address of the backend, uploaded images come from <this host>/storage/...
API_URL=https://admin.example.com/api/v1

# public address of the website (canonical URLs, sitemap, Open Graph)
NEXT_PUBLIC_SITE_URL=https://example.com

# identical to REVALIDATE_SECRET in backend/.env
REVALIDATE_SECRET=PASTE_THE_SAME_VALUE

# optional Cloudflare Turnstile site key (backend needs TURNSTILE_SECRET too)
NEXT_PUBLIC_TURNSTILE_SITE_KEY=
```

The values are read at **build time and at start**. If you change them later, rebuild.

**The build calls the backend API** (page paths, projects, careers). So before `npm run build`:

1. The backend must be finished and answering (Steps 7 to 11, nginx included). Test from the server itself:
   ```bash
   curl -i https://admin.example.com/api/v1/ping       # 200 + JSON
   ```
2. The server must resolve the API host name. A real domain with DNS is fine. A test name (`test.residential.lan`) only exists in your own `hosts` file, so add it on the server too:
   ```bash
   echo "127.0.0.1 test.residential.lan" | sudo tee -a /etc/hosts     # backend on this same server
   getent hosts test.residential.lan
   ```
   Without it the build fails with `fetch failed ... getaddrinfo ENOTFOUND <host>` and `Failed to collect page data for /career/[slug]`.

Build and start:

```bash
cd /var/www/residential/frontend
rm -rf .next
npm ci
npm run build
pm2 start ecosystem.config.js
pm2 save
pm2 startup                       # prints one "sudo env PATH=... pm2 startup ..." line: copy and run it
```

Check: `pm2 status` shows `residential-web  online`, and `curl -I http://127.0.0.1:3000` returns `200`.

Notes:
- Next.js calls the API **server-side only** (forms go through Next route handlers), so no CORS setup is needed.
- `next/image` only loads images from the host in `API_URL` under `/storage/**`. The API domain must be public over HTTPS (a private/LAN IP is blocked, see "Test server notes").

---

## Step 11. Nginx (two sites)

### 11.1 Backend site

```bash
sudo nano /etc/nginx/sites-available/residential-backend
```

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
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 120;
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

### 11.2 Frontend site

```bash
sudo nano /etc/nginx/sites-available/residential-frontend
```

```nginx
server {
    listen 80;
    server_name example.com www.example.com;

    location / {
        proxy_pass http://127.0.0.1:3000;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "upgrade";
    }
}
```

### 11.3 Enable both and reload

```bash
sudo ln -s /etc/nginx/sites-available/residential-backend  /etc/nginx/sites-enabled/
sudo ln -s /etc/nginx/sites-available/residential-frontend /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default       # remove the default welcome site
sudo nginx -t                                     # must say "syntax is ok"
sudo systemctl reload nginx
```

Never expose `.env`, `storage/` (except `public/storage`) or `vendor/`. The document root is `public` only.

---

## Step 12. HTTPS (Let's Encrypt)

Filament login uses cookies, HTTPS is required in production. DNS A records must already point to the server.

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d admin.example.com
sudo certbot --nginx -d example.com -d www.example.com
sudo certbot renew --dry-run                      # auto-renew works
```

Certbot edits the nginx files and adds the redirect to HTTPS.

If a proxy / Cloudflare / load balancer in front of nginx ends HTTPS, set `TRUSTED_PROXIES=*` (or a comma list of IPs) in `backend/.env`, then `php artisan optimize`. Without it Filament generates `http://` URLs and login/redirects break.

---

## Step 13. Content

Either move the current local data (content + images already imported):

```bash
# on the local machine
mysqldump residential > residential.sql
rsync -av backend/storage/app/public/ user@server:/var/www/residential/backend/storage/app/public/
# on the server
mysql -u residential -p residential < residential.sql
sudo chown -R www-data:www-data /var/www/residential/backend/storage
```

Or re-run the importers on the server (needs the old site reachable, resumable):

```bash
cd /var/www/residential/backend
php artisan shanta:import                 # content + ~2,133 images (1.4 GB)
php artisan shanta:import-icons           # amenity SVG icons
php artisan projects:canonicalize && php artisan projects:fix-coords
php artisan home:canonicalize --download
php artisan pages:canonicalize
php artisan news:canonicalize
```

Then in `/admin` -> Site Settings: logo (light/dark), loader image, favicon, social links, SEO defaults, contact info.

---

## Step 14. Verify

- [ ] `https://admin.example.com/up` returns 200
- [ ] `https://admin.example.com/api/v1/ping` returns JSON, `/api/v1/layout` returns menu + settings
- [ ] `/admin` login works over HTTPS, no mixed-content warnings, dashboard widgets load
- [ ] Upload an image in admin; it opens at `https://admin.example.com/storage/...`
- [ ] `https://example.com` opens, images show
- [ ] Edit a page in admin; the website updates within a few seconds (revalidate works)
- [ ] Submit the Contact form on the website; a lead appears in CRM and the notification mail arrives
- [ ] `php artisan schedule:list` shows `crm:remind`; `sudo supervisorctl status` shows worker RUNNING; `pm2 status` shows `residential-web` online
- [ ] `storage/logs/laravel-*.log` has no new errors
- [ ] `APP_DEBUG=false`, admin default password changed

---

## Admin panel (Filament) hardening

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
7. Never paste `.env` contents (DB password, `ADMIN_PASSWORD`, `REVALIDATE_SECRET`) into chats or tickets. If you did, change them.

---

## Backups

```bash
sudo crontab -e
```

```cron
# nightly DB dump + uploads (as root)
0 2 * * * mysqldump residential | gzip > /backup/residential-$(date +\%F).sql.gz
0 3 * * * rsync -a /var/www/residential/backend/storage/app/public/ /backup/storage/
```

(`mkdir -p /backup` first. If `mysqldump` asks for a password, put the credentials in `/root/.my.cnf`.)

Keep 7–30 days, copy off the server (S3 / another VPS). Test a restore once. Store the `.env` backup separately and privately.

---

## Update procedure (every release)

```bash
cd /var/www/residential
git pull

# backend
cd backend
php artisan down --retry=60                  # optional maintenance page
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan filament:upgrade                 # republish Filament assets after package updates
php artisan filament:optimize
php artisan optimize
php artisan queue:restart
php artisan up

# frontend (only when frontend/ changed)
cd ../frontend
npm ci && rm -rf .next && npm run build
pm2 restart residential-web
```

Rollback: `git checkout <previous-tag>`, `composer install`, rebuild the frontend, restore the DB backup if a migration must be undone.

---

## Test server notes (no real domain, plain HTTP, e.g. `test.residential.lan`)

- Use `http://` in every URL: `APP_URL=http://test.residential.lan`, `FRONTEND_URL=http://<frontend-host>`, `API_URL=http://test.residential.lan/api/v1`.
- `SESSION_SECURE_COOKIE=false`, otherwise admin login loops (419) on HTTP.
- Skip certbot. Add the two host names to the `hosts` file of every computer that opens the site (server IP -> name).
- **Images blocked on the website:** production `next/image` refuses private / LAN IPs. Start the frontend with `NEXT_IMAGE_ALLOW_LOCAL=1` (add to `env` in `frontend/ecosystem.config.js`, or the `.env.production`), rebuild, `pm2 restart residential-web`. Do not use this on the real public server.
- Backend and frontend on the same machine: `FRONTEND_URL=http://127.0.0.1:3000` also works for the revalidate call.
- **Both on ONE host name** (e.g. only `test.residential.lan`, no separate `admin.` name): `location /` goes to Next.js, so every backend path must be listed before it in nginx, otherwise admin shows an unstyled login form and login does not work. Backend paths: `/api/`, `/storage/`, `/admin`, `/livewire`, `/up`, plus the static folders `/css/filament/`, `/js/filament/`, `/fonts/filament/` (serve these with `root /var/www/html/residential/backend/public; try_files $uri =404;`). Two host names (Step 11) avoid all of this and are the better setup.
- `APP_URL` is the plain host (`http://test.residential.lan`), never with `/api/v1`. Otherwise image URLs become `/api/v1/storage/...` and Next.js refuses them (it only allows `/storage/**`).
- Database on another machine (e.g. `192.168.100.216`): put that IP in `DB_HOST`, and the MySQL user must be allowed from the web server's IP.

---

## Common problems

| Symptom | Cause / fix |
|---|---|
| `composer install`: "your php version (8.1.2) does not satisfy" | PHP too old. Do Step 2 (PHP 8.3), then `php -v` |
| `composer install`: "requires ext-dom / ext-intl missing" | `sudo apt install php8.3-xml php8.3-intl`, check `php -m` |
| `composer install` fails at the end with Redis / DB "Connection refused" | the post-install hooks boot Laravel. Use `--no-scripts` (Step 7.1), fix `.env`, then run Step 7.4 |
| "Do not run Composer as root" | use a normal user, or `COMPOSER_ALLOW_SUPERUSER=1 composer ...` |
| `.env` values ignored, DB errors although `.env` looks right | a space before `DB_HOST=` etc., or cached config: remove spaces, `php artisan optimize:clear` then `optimize` |
| 502 Bad Gateway | `fastcgi_pass` socket name does not match `ls /run/php/`, or php-fpm not running: `sudo systemctl status php8.3-fpm` |
| 500 error, blank page | check `storage/logs/laravel.log`; usually permissions on `storage` / `bootstrap/cache` or missing `APP_KEY` |
| Admin shows only "Dashboard" with the stock "Welcome / filament v5" cards, no sidebar menu, no date filter | `app/Providers/Filament/AdminPanelProvider.php` was overwritten by Filament's stock file (someone ran `php artisan filament:install --panels` or `make:filament-panel`). Never run those here, the panel already exists. Restore: `git checkout -- backend/app/Providers/Filament/AdminPanelProvider.php backend/bootstrap/providers.php`, then `php artisan filament:optimize-clear && php artisan optimize:clear && rm -rf bootstrap/cache/filament && php artisan filament:optimize && php artisan optimize`, restart php-fpm, log in again. Check with `git status --short` (no `M` lines) |
| Sidebar empty even though the right provider is in place | the user has no role. Sidebar items and dashboard widgets are role based: `php artisan tinker`, `User::where('email', '...')->first()->assignRole('Super Admin')`, then `php artisan permission:cache-reset`, log in again |
| Admin CSS / JS missing (unstyled login form) | run `php artisan filament:assets`; `curl -I <host>/css/filament/filament/app.css` must be `200 text/css`. If it is `404` with `X-Powered-By: Next.js`, nginx sends `/css/` to the website: add the Filament static + `/livewire` locations (Test server notes), or use two host names |
| Images 404 | `php artisan storage:link` not run, or nginx root not `public` |
| Upload fails | `upload_max_filesize` / `post_max_size` (php.ini, restart php-fpm) or nginx `client_max_body_size` too small |
| Login loops / 419 expired | `APP_URL` wrong (must not contain `/api/v1`), `SESSION_SECURE_COOKIE=true` on plain HTTP, or missing `TRUSTED_PROXIES` behind a proxy |
| Config change ignored | cached config, run `php artisan optimize:clear` then `optimize` |
| Emails not sent | `MAIL_MAILER` still `log`, or queue worker not running (`supervisorctl status`) |
| Website not updating after admin save | `FRONTEND_URL` / `REVALIDATE_SECRET` mismatch, or frontend `/api/revalidate` unreachable |
| Website images broken, API on LAN / private IP | `next/image` blocks private IPs in production, see Test server notes |
| `npm run build`: `SyntaxError: Unexpected token '?'` | Node is too old (apt gives v12). Remove it and install Node 22 (Step 4), `hash -r`, `node -v`, then `rm -rf node_modules .next && npm ci` |
| `npm run build`: `fetch failed` / `ENOTFOUND <host>` / `Failed to collect page data` | server cannot reach the API. Add the host to `/etc/hosts` (Step 10), make sure `curl <API_URL>/ping` works first |
| Website shows old env values | `.env.production` is read at build time: `npm run build` again, `pm2 restart residential-web` |
| Dashboard widgets error `Class "Redis"` / connection refused | Redis down (`sudo systemctl status redis-server`) or `php8.3-redis` / predis missing |
| `pm2` app gone after reboot | run `pm2 save` and the `pm2 startup` command from Step 10 |
