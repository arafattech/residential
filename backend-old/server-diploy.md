# Server deploy guide (`http://test.residential.lan` — Backend + Frontend on one host)

> **Important:** `backend-old/` is the legacy Filament 5 backend kept in the repository for reference only — **it is NOT used on the server** (do not delete it, just ignore it during deploy). All steps below deploy the active **`backend/`** (Laravel 12 custom admin, no Filament) and **`frontend/`** (canonical copy: [`../backend/server-diploy.md`](../backend/server-diploy.md)).

Whole project on one Ubuntu server under **`http://test.residential.lan`**:

| Part | URL / Role | Folder / Service | Port |
|---|---|---|---|
| Frontend (Website) | `http://test.residential.lan` | `frontend/` (Next.js 16, kept alive by PM2) | `127.0.0.1:3000` |
| Backend Admin | `http://test.residential.lan/admin/login` | `backend/` (Laravel 12 custom admin, no Filament) | PHP 8.3-FPM socket |
| Backend API | `http://test.residential.lan/api/v1` (`/api/v1/ping`, `/api/v1/layout`, ...) | `backend/` | PHP 8.3-FPM socket |
| Uploaded Media | `http://test.residential.lan/storage/...` | `backend/public/storage` -> `backend/storage/app/public` | static via Nginx |
| Admin CSS / JS | `http://test.residential.lan/admin-ui/...` | `backend/public/admin-ui` | static via Nginx |
| Health Check | `http://test.residential.lan/up` | `backend/` | PHP 8.3-FPM socket |
| Database | MySQL (`residential`) | `mysql-server` | `3306` |
| Queue & Cache | Redis + Supervisor worker | `redis-server`, `supervisor` | `6379` |

> **Important (`APP_URL` vs `API_URL`):**
> - In **`backend/.env`**: set `APP_URL=http://test.residential.lan` (**without** `/api/v1`, and with `http://`). Laravel uses `APP_URL` for `/admin/login`, `/admin-ui/...`, and `/storage/...` image URLs.
> - In **`frontend/.env.production`**: set `API_URL=http://test.residential.lan/api/v1` (**with** `/api/v1`, and with `http://`). Next.js uses `API_URL` to call the Laravel API.

---

## Step 0. What you need before starting

- Ubuntu **22.04 or 24.04** server, 2 GB RAM minimum, root or sudo access.
- On the **server itself**, map `test.residential.lan` to `127.0.0.1` so Next.js SSR/build can call `http://test.residential.lan/api/v1`:
  ```bash
  echo "127.0.0.1 test.residential.lan" | sudo tee -a /etc/hosts
  getent hosts test.residential.lan
  ```
- On **every PC/laptop** that opens `http://test.residential.lan` in a browser, add `<SERVER_LAN_IP> test.residential.lan` to its `hosts` file (or local DNS).

---

## Step 1. Update server and firewall

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y git unzip curl ufw software-properties-common

sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
```

---

## Step 2. Install PHP 8.3 + extensions

**PHP must be 8.2 or newer** (Ubuntu 22.04 ships 8.1, which fails `composer install`).

```bash
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y php8.3-cli php8.3-fpm php8.3-common php8.3-mysql php8.3-redis \
  php8.3-xml php8.3-mbstring php8.3-curl php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath
```

Make PHP 8.3 default and check:

```bash
sudo update-alternatives --set php /usr/bin/php8.3
php -v                                                    # must say 8.3.x
php -m | grep -Ei 'dom|intl|mbstring|xml|zip|gd|bcmath|pdo_mysql|redis'
```

Raise upload limits in `/etc/php/8.3/fpm/php.ini`:

```bash
sudo nano /etc/php/8.3/fpm/php.ini
```

Set:

```ini
upload_max_filesize = 64M
post_max_size       = 64M
memory_limit        = 512M
max_execution_time  = 120
```

Restart PHP-FPM:

```bash
sudo systemctl enable --now php8.3-fpm
sudo systemctl restart php8.3-fpm
ls /run/php/            # php8.3-fpm.sock must exist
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

## Step 4. Install Node.js 22 + PM2 (for the frontend)

Next.js 16 requires Node 20.9+.

```bash
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
sudo npm install -g pm2
node -v && npm -v && pm2 -v
```

Node is needed only for `frontend/`. `backend/` already ships built admin assets in `backend/public/admin-ui`.

---

## Step 5. Create the MySQL database

```bash
sudo mysql
```

```sql
CREATE DATABASE residential CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'residential'@'localhost' IDENTIFIED BY 'CHANGE_THIS_STRONG_PASSWORD';
GRANT ALL PRIVILEGES ON residential.* TO 'residential'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Test: `mysql -u residential -p residential -e "select 1"` (If MySQL is on a separate machine, e.g. `192.168.100.216`, set `DB_HOST` to that IP and allow `'residential'@'<web-server-ip>'`.)

---

## Step 6. Get the project code

```bash
sudo mkdir -p /var/www/html/residential
sudo chown -R $USER:www-data /var/www/html/residential
cd /var/www/html/residential
git clone <repo-url> .            # or unzip the project here
ls                                # backend  backend-old  frontend ... (only backend/ and frontend/ are used)
```

---

## Step 7. Backend setup (`backend/`)

### 7.1 Install PHP dependencies

```bash
cd /var/www/html/residential/backend
composer install --no-dev --optimize-autoloader --no-scripts
```

*(Run as your normal user, or prefix `COMPOSER_ALLOW_SUPERUSER=1` if running as root.)*

### 7.2 Configure `backend/.env`

```bash
cp .env.example .env
nano .env
```

Use these values (**no leading spaces**, and **`APP_URL` must NOT have `/api/v1`**):

```dotenv
APP_NAME="Pilestone"
APP_ENV=production
APP_DEBUG=false
APP_URL=http://test.residential.lan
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
SESSION_SECURE_COOKIE=false      # MUST be false on plain http://test.residential.lan (true only on HTTPS)
FILESYSTEM_DISK=local
QUEUE_CONNECTION=redis
CACHE_STORE=redis
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=no-reply@test.residential.lan
MAIL_FROM_NAME="${APP_NAME}"

# Initial admin user (used by db:seed if DB is empty)
ADMIN_NAME="Super Admin"
ADMIN_EMAIL=admin@admin.test
ADMIN_PASSWORD=CHANGE_THIS_ADMIN_PASSWORD

# Next.js website URL + shared cache revalidation secret
FRONTEND_URL=http://test.residential.lan
REVALIDATE_SECRET=PASTE_RANDOM_SECRET_HERE

TRUSTED_PROXIES=
TURNSTILE_SECRET=
```

Generate a secret for `REVALIDATE_SECRET` with `openssl rand -hex 32` (keep the exact same value for `frontend/.env.production`).

### 7.3 Run first-time Artisan setup

```bash
cd /var/www/html/residential/backend
php artisan key:generate --force
php artisan package:discover --ansi
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan forms:install
```

### 7.4 Permissions & cache

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
sudo chmod o+rx /var/www /var/www/html /var/www/html/residential /var/www/html/residential/backend /var/www/html/residential/backend/public
php artisan optimize
```

*(Whenever you edit `backend/.env` later, run `php artisan optimize:clear && php artisan optimize`.)*

---

## Step 8. Queue worker (Supervisor) and Scheduler (Cron)

### 8.1 Supervisor worker

```bash
sudo nano /etc/supervisor/conf.d/residential-worker.conf
```

```ini
[program:residential-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/html/residential/backend/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/html/residential/backend/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status
```

### 8.2 Cron scheduler (`crm:remind`)

```bash
sudo crontab -u www-data -e
```

Add:

```cron
* * * * * cd /var/www/html/residential/backend && php artisan schedule:run >> /dev/null 2>&1
```

---

## Step 9. Nginx (single domain `test.residential.lan` for Backend + Frontend)

Because both Backend (`/admin/login`, `/api/v1/...`, `/storage/...`, `/admin-ui/...`) and Frontend (`/`) share **`http://test.residential.lan`**, configure **one** Nginx site that sends backend paths to PHP-FPM and everything else (including Next.js's own `/api/revalidate`, `/api/form/*`, `/api/inquiry`, `/api/news`) to Next.js on `127.0.0.1:3000`:

```bash
sudo nano /etc/nginx/sites-available/residential
```

Paste:

```nginx
server {
    listen 80;
    server_name test.residential.lan;

    root /var/www/html/residential/backend/public;
    index index.php;

    client_max_body_size 64M;      # admin image / video uploads

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    # 1. Admin panel static CSS & JS (backend/public/admin-ui/*)
    location ^~ /admin-ui/ {
        expires 7d;
        add_header Cache-Control "public";
        try_files $uri =404;
    }

    # 2. Uploaded media files (backend/public/storage/*)
    location ^~ /storage/ {
        expires 30d;
        add_header Cache-Control "public";
        try_files $uri =404;
    }

    # 3. Laravel routes ONLY:
    #    - /admin and /admin/* (e.g. /admin/login)
    #    - /api/v1/* and /api/user
    #    - /up (health check)
    #    IMPORTANT: Do NOT match all /api/* here, because Next.js uses
    #    /api/revalidate, /api/form/*, /api/inquiry, /api/news, /api/job-application.
    location ~ ^/(admin(/.*)?|api/v1(/.*)?|api/user|up)$ {
        try_files $uri /index.php?$query_string;
    }

    location = /index.php {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 120;
    }

    # 4. Everything else -> Next.js Frontend (http://test.residential.lan)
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

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable and reload Nginx:

```bash
sudo ln -sf /etc/nginx/sites-available/residential /etc/nginx/sites-enabled/residential
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx
```

Verify the backend is reachable through Nginx **before** building the frontend:

```bash
curl -i http://test.residential.lan/api/v1/ping        # must return 200 + JSON
curl -I http://test.residential.lan/admin/login        # must return 200
curl -I http://test.residential.lan/admin-ui/admin.css # must return 200 text/css
```

---

## Step 10. Import Pilestone database & media (before building frontend)

Copy your local Pilestone database dump and `backend/storage/app/public/` (which contains `pilestone/` images, logos, favicon, and brochure) to the server:

```bash
# Run on your LOCAL machine:
mysqldump -u root -p residential > residential.sql
scp residential.sql user@server:/tmp/residential.sql
rsync -av backend/storage/app/public/ user@server:/var/www/html/residential/backend/storage/app/public/

# Run on the SERVER:
mysql -u residential -p residential < /tmp/residential.sql
rm -f /tmp/residential.sql
cd /var/www/html/residential/backend
php artisan storage:link
sudo chown -R www-data:www-data /var/www/html/residential/backend/storage
php artisan optimize:clear && php artisan optimize
```

> Do **not** run `php artisan shanta:import` — that command belonged to the old Shanta dataset.

---

## Step 11. Frontend setup (`frontend/`)

Configure `frontend/.env.production`:

```bash
cd /var/www/html/residential/frontend
cp .env.production.example .env.production
nano .env.production
```

Set (**note `http://` with `//`, and `/api/v1` at the end of `API_URL`**):

```dotenv
# Laravel API endpoint
API_URL=http://test.residential.lan/api/v1

# Public site URL
NEXT_PUBLIC_SITE_URL=http://test.residential.lan

# Must match REVALIDATE_SECRET in backend/.env
REVALIDATE_SECRET=PASTE_RANDOM_SECRET_HERE

# Required on test.residential.lan / LAN IPs so next/image allows loading /storage/... from a local IP
NEXT_IMAGE_ALLOW_LOCAL=1

# Optional Cloudflare Turnstile site key
NEXT_PUBLIC_TURNSTILE_SITE_KEY=
```

Build and start with PM2:

```bash
cd /var/www/html/residential/frontend
rm -rf .next
npm ci
npm run build
pm2 start ecosystem.config.js
pm2 save
pm2 startup                       # copy and run the sudo command it prints
```

Check:

```bash
pm2 status                                    # residential-web  online
curl -I http://test.residential.lan           # 200 OK
```

---

## Step 12. Verify everything

- [ ] `http://test.residential.lan` loads the Pilestone frontend with all images
- [ ] `http://test.residential.lan/projects` loads projects and dynamic status filtering works
- [ ] `http://test.residential.lan/admin/login` opens the styled login page and signs into `/admin`
- [ ] `http://test.residential.lan/api/v1/ping` and `http://test.residential.lan/api/v1/layout` return JSON
- [ ] Uploading an image in `/admin` serves cleanly at `http://test.residential.lan/storage/...`
- [ ] Saving a project or page in `/admin` updates `http://test.residential.lan` within a few seconds (`/api/revalidate` hits Next.js)
- [ ] Submitting the Contact form on `http://test.residential.lan/contact/contact-us` creates a lead in `/admin`
- [ ] `sudo supervisorctl status` shows `residential-worker` `RUNNING`, and `pm2 status` shows `residential-web` `online`

---

## Going live on a real domain with HTTPS later

When moving from `http://test.residential.lan` to a public domain (e.g. `https://pilestone.com` on the same single-domain layout):

1. Point DNS `A` record to the server IP and update `server_name` in `/etc/nginx/sites-available/residential`.
2. Run Certbot:
   ```bash
   sudo apt install -y certbot python3-certbot-nginx
   sudo certbot --nginx -d pilestone.com -d www.pilestone.com
   ```
3. In `backend/.env`: set `APP_URL=https://pilestone.com`, `FRONTEND_URL=https://pilestone.com`, `SESSION_SECURE_COOKIE=true`, then run `php artisan optimize:clear && php artisan optimize`.
4. In `frontend/.env.production`: set `API_URL=https://pilestone.com/api/v1`, `NEXT_PUBLIC_SITE_URL=https://pilestone.com`, and **remove** `NEXT_IMAGE_ALLOW_LOCAL=1`. Rebuild (`rm -rf .next && npm run build && pm2 restart residential-web`).

---

## Update procedure (every release)

```bash
cd /var/www/html/residential
git pull

# 1. Backend (always backend/, never backend-old/)
cd backend
php artisan down --retry=60
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear && php artisan optimize
php artisan queue:restart
php artisan up

# 2. Frontend (when frontend/ or .env.production changed)
cd ../frontend
npm ci && rm -rf .next && npm run build
pm2 restart residential-web
```

---

## Backups

```bash
sudo crontab -e
```

```cron
0 2 * * * mysqldump residential | gzip > /backup/residential-$(date +\%F).sql.gz
0 3 * * * rsync -a /var/www/html/residential/backend/storage/app/public/ /backup/storage/
```

---

## Common problems

| Symptom | Cause / fix |
|---|---|
| Admin login loops / `419 Page Expired` on `http://test.residential.lan/admin/login` | `SESSION_SECURE_COOKIE` is `true` on plain HTTP, or `APP_URL` has `/api/v1`. Set `APP_URL=http://test.residential.lan` and `SESSION_SECURE_COOKIE=false` in `backend/.env`, then `php artisan optimize:clear && php artisan optimize` |
| Admin login page has no CSS (unstyled HTML) | `curl -I http://test.residential.lan/admin-ui/admin.css` must return `200 text/css`. Check the `location ^~ /admin-ui/` block in Nginx and make sure `APP_URL` in `backend/.env` has **no** `/api/v1` |
| Invalid URL error on `npm run build` (`http:test.residential.lan...`) | Missing `//` after `http:`. Must be `API_URL=http://test.residential.lan/api/v1` |
| `npm run build` fails with `ENOTFOUND test.residential.lan` or `fetch failed` | Add `127.0.0.1 test.residential.lan` to `/etc/hosts` on the server and verify `curl http://test.residential.lan/api/v1/ping` returns `200` before building |
| Contact form / inquiry / revalidate returns 404 | Nginx sent all `/api/*` to Laravel. Only `/api/v1/*` and `/api/user` should go to Laravel (Step 9), so `/api/form/*`, `/api/inquiry`, `/api/news`, `/api/revalidate` reach Next.js |
| Images broken (`/_next/image` 400 / invalid src) | Ensure `APP_URL=http://test.residential.lan` (no `/api/v1`), `php artisan storage:link` was run, and `NEXT_IMAGE_ALLOW_LOCAL=1` is in `frontend/.env.production` before `npm run build` |
| Sidebar empty after login | User has no role: `php artisan tinker` -> `App\Models\User::where('email','...')->first()->assignRole('Super Admin');` -> `php artisan permission:cache-reset` |
| 502 Bad Gateway | On `/admin` or `/api/v1`: check `sudo systemctl status php8.3-fpm` and `/run/php/php8.3-fpm.sock`. On `/`: check `pm2 status` (`127.0.0.1:3000`) |
