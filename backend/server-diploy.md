# Server deploy guide (`http://test.residential.lan` — Backend + Frontend on one host)

Whole project on one Ubuntu server under **`http://test.residential.lan`**:

| Part | URL / Role | Folder / Service | Port |
|---|---|---|---|
| Frontend (Website) | `http://test.residential.lan` | `frontend/` (Next.js 16, kept alive by PM2) | `127.0.0.1:3000` (default; set `WEB_PORT` in `frontend/.env` if 3000 is taken, see Step 11) |
| Backend Admin | `http://test.residential.lan/admin/login` | `backend/` (Laravel 12 custom admin, no Filament) | PHP 8.3-FPM socket |
| Backend API | `http://test.residential.lan/api/v1` (`/api/v1/ping`, `/api/v1/layout`, ...) | `backend/` | PHP 8.3-FPM socket |
| Uploaded Media | `http://test.residential.lan/storage/...` | `backend/public/storage` -> `backend/storage/app/public` | static via Nginx |
| Admin CSS / JS | `http://test.residential.lan/admin-ui/...` | `backend/public/admin-ui` | static via Nginx |
| Health Check | `http://test.residential.lan/up` | `backend/` | PHP 8.3-FPM socket |
| Database | MySQL (`pilestonebd`) | `mysql-server` | `3306` |
| Queue & Cache | Redis + Supervisor worker | `redis-server`, `supervisor` | `6379` |

> **Folder note:** Always use **`backend/`** and **`frontend/`**. The `backend-old/` folder is the old Filament 5 backend kept for reference only — **do not delete it and do not run deploy commands inside `backend-old/`**.

> **Important (`APP_URL` vs `API_URL`):**
> - In **`backend/.env`**: set `APP_URL=http://test.residential.lan` (**without** `/api/v1`, and with `http://`). Laravel uses `APP_URL` for `/admin/login`, `/admin-ui/...`, and `/storage/...` image URLs.
> - If `APP_URL` ends in `/api/v1` by mistake (for example `https://pilestonebd.com/api/v1`), the code drops that part (`config/app.php` and `config/filesystems.php`), so images still come out as `https://pilestonebd.com/storage/...`. After a `git pull` of that change run `php artisan optimize:clear && php artisan optimize` in **`/var/www/html/residential/backend`** (the old value is cached). Keep `APP_URL` clean anyway.
> - `next/image` only loads pictures from a host listed in `frontend/next.config.ts`: the host of `API_URL` and of `NEXT_PUBLIC_SITE_URL`, each with and without `www.` (otherwise `/_next/image` answers `400 "url" parameter is not allowed` and every picture is broken). So `APP_URL=https://site.com` with `API_URL=https://www.site.com/api/v1` works. This is read when the frontend is **built**: after changing it run `rm -rf .next && npm run build && pm2 restart residential-web` in **`/var/www/html/residential/frontend`**.
> - In **`frontend/.env.production`**: set `API_URL=http://test.residential.lan/api/v1` (**with** `/api/v1`, and with `http://`). Next.js uses `API_URL` to call the Laravel API.

---

## How to read this guide (which command runs where)

Every command block starts with a comment line that says **where** to run it:

```bash
# Run on: SERVER      Folder: /var/www/html/residential/backend
cd /var/www/html/residential/backend
php artisan migrate --force
```

- **Run on** — `SERVER` = the Ubuntu server (SSH in). `YOUR PC` = your own computer, not the server.
- **Folder** — the folder you must be in. When the folder matters, the first line of the block is a `cd` into it, so you can paste the whole block from any starting folder. `Folder: any` = the folder does not matter (every path in the block is a full path).
- **File** — every file you create or change has its **full path** written above its block. **No text editor is needed anywhere in this guide**: files are written with `sudo tee`, `cat >` or `sed`, so there is nothing to save and nothing to exit.
- As `root` the word `sudo` is optional; as a normal user keep it.
- `php artisan ...` and `composer ...` always run in `/var/www/html/residential/backend`. `npm ...` and `pm2 start` always run in `/var/www/html/residential/frontend`. Never run anything in `backend-old/`.

### Where everything lives on the server

| What | Full path |
|---|---|
| Project root (the git clone) | `/var/www/html/residential` |
| Backend folder (Laravel) | `/var/www/html/residential/backend` |
| Backend settings file | `/var/www/html/residential/backend/.env` |
| Frontend folder (Next.js) | `/var/www/html/residential/frontend` |
| Frontend settings file | `/var/www/html/residential/frontend/.env.production` |
| PM2 process file | `/var/www/html/residential/frontend/ecosystem.config.js` |
| Nginx site file | `/etc/nginx/sites-available/residential` (linked from `/etc/nginx/sites-enabled/residential`) |
| Supervisor worker file | `/etc/supervisor/conf.d/residential-worker.conf` |
| PHP-FPM limits | `/etc/php/8.3/fpm/php.ini` |
| PHP-FPM socket | `/run/php/php8.3-fpm.sock` |
| Hosts file (server) | `/etc/hosts` |
| Scheduler cron of `www-data` | changed with `crontab -u www-data` (stored by cron in `/var/spool/cron/crontabs/www-data`, never edit that file by hand) |
| Uploaded media | `/var/www/html/residential/backend/storage/app/public` (served as `/storage/...`) |
| Laravel log | the newest file in `/var/www/html/residential/backend/storage/logs/`: `laravel-YYYY-MM-DD.log` when `.env` has `LOG_CHANNEL=daily`, otherwise one file `laravel.log` (list them with `ls -lt /var/www/html/residential/backend/storage/logs/`) |
| Worker log | `/var/www/html/residential/backend/storage/logs/worker.log` |
| Nginx logs | `/var/log/nginx/error.log` and `/var/log/nginx/access.log` |
| PM2 logs | `pm2 logs residential-web` (files in `~/.pm2/logs/` of the user that started PM2) |

**Changing one value in `.env` later** (same pattern for any `KEY`; replace the new value after the `=`):

```bash
# Run on: SERVER      Folder: /var/www/html/residential/backend
cd /var/www/html/residential/backend
sed -i 's|^APP_URL=.*|APP_URL=http://test.residential.lan|' .env     # replaces the whole APP_URL line
grep -n '^APP_URL=' .env                                             # check what was saved
php artisan optimize:clear && php artisan optimize                   # .env is cached: always run this after a change
```

---

## Step 0. What you need before starting

- Ubuntu **22.04 or 24.04** server, 2 GB RAM minimum, root or sudo access.
- On the **server itself**, map `test.residential.lan` to `127.0.0.1` so Next.js SSR/build can call `http://test.residential.lan/api/v1` (file changed: `/etc/hosts`):
  ```bash
  # Run on: SERVER      Folder: any
  echo "127.0.0.1 test.residential.lan" | sudo tee -a /etc/hosts
  getent hosts test.residential.lan
  ```
- On **every PC/laptop** that opens `http://test.residential.lan` in a browser, add `<SERVER_LAN_IP> test.residential.lan` to its `hosts` file (or local DNS). Windows: `C:\Windows\System32\drivers\etc\hosts` (open Notepad as Administrator). Linux/macOS: `/etc/hosts`.

---

## Step 1. Update server and firewall

```bash
# Run on: SERVER      Folder: any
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
# Run on: SERVER      Folder: any
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y php8.3-cli php8.3-fpm php8.3-common php8.3-mysql php8.3-redis \
  php8.3-xml php8.3-mbstring php8.3-curl php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath
```

Make PHP 8.3 default and check:

```bash
# Run on: SERVER      Folder: any
sudo update-alternatives --set php /usr/bin/php8.3
php -v                                                    # must say 8.3.x
php -m | grep -Ei 'dom|intl|mbstring|xml|zip|gd|bcmath|pdo_mysql|redis'
```

Raise the upload limits in **`/etc/php/8.3/fpm/php.ini`** (`upload_max_filesize = 64M`, `post_max_size = 64M`, `memory_limit = 512M`, `max_execution_time = 120`) with one command:

```bash
# Run on: SERVER      Folder: any
sudo sed -i -E \
  -e 's/^;?\s*upload_max_filesize\s*=.*/upload_max_filesize = 64M/' \
  -e 's/^;?\s*post_max_size\s*=.*/post_max_size = 64M/' \
  -e 's/^;?\s*memory_limit\s*=.*/memory_limit = 512M/' \
  -e 's/^;?\s*max_execution_time\s*=.*/max_execution_time = 120/' \
  /etc/php/8.3/fpm/php.ini
grep -E '^(upload_max_filesize|post_max_size|memory_limit|max_execution_time)' /etc/php/8.3/fpm/php.ini   # must print the 4 values above
```

Restart PHP-FPM:

```bash
# Run on: SERVER      Folder: any
sudo systemctl enable --now php8.3-fpm
sudo systemctl restart php8.3-fpm
ls /run/php/            # php8.3-fpm.sock must exist
```

---

## Step 3. Install Composer, MySQL, Redis, Nginx, Supervisor

```bash
# Run on: SERVER      Folder: any folder you can write to (composer.phar is downloaded into it), so the block uses your home folder
cd ~
sudo apt install -y nginx mysql-server redis-server supervisor
sudo systemctl enable --now nginx mysql redis-server supervisor

# Composer 2
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
composer -V
redis-cli ping          # PONG

# Check nothing is missing (every line must say OK)
for p in nginx mysql-server redis-server supervisor php8.3-fpm; do dpkg -s $p >/dev/null 2>&1 && echo "OK       $p" || echo "MISSING  $p"; done
```

A line says `MISSING`? Install just that one: `sudo apt update && sudo apt install -y <name>`. If apt says `Unable to locate package`, run `sudo add-apt-repository -y universe && sudo apt update` first (`supervisor` lives in the `universe` repository). One unknown name makes apt install **none** of the names in the same command, so one bad name in the first line above leaves the other packages out too.

---

## Step 4. Install Node.js 22 + PM2 (for the frontend)

Next.js 16 requires Node 20.9+.

```bash
# Run on: SERVER      Folder: any
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
sudo npm install -g pm2
node -v && npm -v && pm2 -v
```

Node is needed only for `frontend/`. `backend/` already ships built admin assets in `backend/public/admin-ui`.

---

## Step 5. Create the MySQL database

```bash
# Run on: SERVER      Folder: any
sudo mysql
```

That opens the `mysql>` prompt. Type (or paste) these lines at that prompt; `EXIT;` brings you back to the normal shell:

```sql
CREATE DATABASE pilestonebd CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'residential'@'localhost' IDENTIFIED BY 'CHANGE_THIS_STRONG_PASSWORD';
GRANT ALL PRIVILEGES ON pilestonebd.* TO 'residential'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Use a password of **letters and digits only** (for example the output of `openssl rand -hex 16`): Step 7.2 writes it into `.env`, and spaces or characters like `$ # & | \ "` would break that file.

Test:

```bash
# Run on: SERVER      Folder: any
mysql -u residential -p pilestonebd -e "select 1"
```

(If MySQL is on a separate machine, e.g. `192.168.100.216`, set `DB_HOST` to that IP and allow `'residential'@'<web-server-ip>'`.)

### 5.1 A server that already runs with the database `residential`: rename it, keep all data

MySQL cannot rename a database, so the data is copied into a new database `pilestonebd` and the app is pointed at it. The tables, rows, indexes and the MySQL user (`residential`) stay exactly the same; only the database name changes. The old `residential` database is left untouched as a backup until you drop it yourself. The site is in maintenance mode for about a minute.

```bash
# Run on: SERVER      Folder: /var/www/html/residential/backend
cd /var/www/html/residential/backend
php artisan down --retry=60
sudo mysql -N -e "SHOW CREATE DATABASE residential" | grep -o 'CHARACTER SET [a-z0-9_]* COLLATE [a-z0-9_]*'      # note this CHARACTER SET / COLLATE
sudo mysql -e "CREATE DATABASE pilestonebd CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"                      # use the SAME CHARACTER SET / COLLATE as the line above printed
sudo mysqldump --single-transaction --routines --triggers --events --default-character-set=utf8mb4 --hex-blob residential | sudo mysql --default-character-set=utf8mb4 pilestonebd
sudo mysql -e "GRANT ALL PRIVILEGES ON pilestonebd.* TO 'residential'@'localhost'; FLUSH PRIVILEGES;"
```

Check that nothing was lost: both rows must show the same three numbers.

```bash
# Run on: SERVER      Folder: any
sudo mysql -N -e "select 'residential', (select count(*) from residential.pages), (select count(*) from residential.projects), (select count(*) from residential.users) union all select 'pilestonebd', (select count(*) from pilestonebd.pages), (select count(*) from pilestonebd.projects), (select count(*) from pilestonebd.users)"
sudo mysql -N -e "select table_schema, count(*) from information_schema.tables where table_schema in ('residential','pilestonebd') group by 1"      # both: the same number of tables
```

Then point the app at it and bring the site back:

```bash
# Run on: SERVER      Folder: /var/www/html/residential/backend
cd /var/www/html/residential/backend
sed -i 's/^DB_DATABASE=residential$/DB_DATABASE=pilestonebd/' /var/www/html/residential/backend/.env
grep -n '^DB_DATABASE=' /var/www/html/residential/backend/.env                  # must show DB_DATABASE=pilestonebd
php artisan optimize:clear && php artisan optimize
sudo chown -R www-data:www-data /var/www/html/residential/backend/storage /var/www/html/residential/backend/bootstrap/cache
php artisan queue:restart                                                        # the queue worker reads .env only when it starts
php artisan up
curl -s -o /dev/null -w "%{http_code}\n" http://test.residential.lan/api/v1/layout     # must print 200
```

Run the **Backups** block below again: the nightly dump now takes `pilestonebd` (it also removes the old `mysqldump residential` line). When the site has worked on `pilestonebd` for a few days and you are sure, remove the old copy (this cannot be undone):

```bash
# Run on: SERVER      Folder: any
sudo mysql -e "DROP DATABASE residential"
```

---

## Step 6. Get the project code

```bash
# Run on: SERVER      Folder: any (the block moves into /var/www/html/residential itself)
sudo mkdir -p /var/www/html/residential
sudo chown -R $USER:www-data /var/www/html/residential
cd /var/www/html/residential
git clone <repo-url> .            # the dot = clone INTO this folder; or unzip the project here instead
ls                                # backend  backend-old  frontend ... (only backend/ and frontend/ are used)
```

---

## Step 7. Backend setup (`backend/`)

### 7.1 Install PHP dependencies

```bash
# Run on: SERVER      Folder: /var/www/html/residential/backend
cd /var/www/html/residential/backend
composer install --no-dev --optimize-autoloader --no-scripts
```

*(Run as your normal user, or put `COMPOSER_ALLOW_SUPERUSER=1` in front of `composer` if you are `root`.)*

### 7.2 Create `backend/.env`

File: **`/var/www/html/residential/backend/.env`** (written by the command below). Fill the database password first, then run the whole block. The block uses these values (**`APP_URL` must NOT have `/api/v1`**, and `SESSION_SECURE_COOKIE` must be `false` on plain `http://`, `true` only on HTTPS).

```bash
# Run on: SERVER      Folder: /var/www/html/residential/backend
cd /var/www/html/residential/backend

# 1) Your own values. Letters and digits only (no spaces, quotes, $ # & | \ characters).
DB_PASS=CHANGE_THIS_STRONG_PASSWORD        # the MySQL password you set in Step 5
SECRET=$(openssl rand -hex 32)             # REVALIDATE_SECRET; Step 11 copies it from this file into the frontend

# 2) Write the file
cat > .env <<EOF
APP_NAME="Pilestone"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=http://test.residential.lan
APP_LOCALE=en

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pilestonebd
DB_USERNAME=residential
DB_PASSWORD=${DB_PASS}

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=false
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
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=no-reply@test.residential.lan
MAIL_FROM_NAME="\${APP_NAME}"

FRONTEND_URL=http://test.residential.lan
REVALIDATE_SECRET=${SECRET}

TRUSTED_PROXIES=
TURNSTILE_SECRET=
EOF

# 3) Only the owner and PHP-FPM (group www-data) may read it
sudo chown $USER:www-data .env
sudo chmod 640 .env

# 4) Check what was saved
grep -nE '^(APP_URL|APP_ENV|APP_DEBUG|DB_DATABASE|DB_USERNAME|SESSION_SECURE_COOKIE|QUEUE_CONNECTION|CACHE_STORE|FRONTEND_URL)=' .env
```

Mail values (`MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`) are placeholders: change them later with the `sed` pattern shown above the Steps ("Changing one value in `.env` later").

### 7.3 Run first-time Artisan setup

```bash
# Run on: SERVER      Folder: /var/www/html/residential/backend
cd /var/www/html/residential/backend
php artisan key:generate --force
php artisan package:discover --ansi
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan forms:install
```

`db:seed` also fills the default logos (light, dark, favicon) and loader image, the footer contact lines and the copyright line (all editable in Admin > Site settings). The four images are kept in git in **`/var/www/html/residential/backend/database/seeders/assets/branding/`**; seeding copies them to `storage/app/public/branding/` and sets them, so there is nothing to copy by hand for them. A logo or loader you uploaded in the admin is never replaced. Running `php artisan db:seed --class=SiteDefaultsSeeder --force` from **`/var/www/html/residential/backend`** again is safe (it only fills what is empty).

`db:seed` also creates the website's starting **pages**, one for each link of the seeded menu: Home, Who We Are, Our Services, Our Equipment, Our Team, Our Clients, Projects (its header), Contact Us and Privacy Policy. Their content is in **`/var/www/html/residential/backend/database/seeders/assets/pages/pages.json`** and their 90 images are kept in git in **`/var/www/html/residential/backend/database/seeders/assets/pages/images/`**; seeding copies them to `storage/app/public/home/` and `storage/app/public/pilestone/images/`. All of them except Home and Projects are saved as pages made in the admin, so you can edit, rename and delete them in Admin > Pages and add new ones; Home and Projects can be edited but not deleted. Without these pages a new database answers "not found" on the website's home and on every About / Contact menu link. A page that already exists is never changed, and an image already on the disk is never replaced. To add the missing pages to a database that is already running (for example the live one), after a `git pull` run:

```bash
# Run on: SERVER      Folder: /var/www/html/residential/backend
cd /var/www/html/residential/backend
php artisan db:seed --class=DefaultPagesSeeder --force
sudo chown -R www-data:www-data storage/app/public
php artisan optimize:clear && php artisan optimize
```

The Home page comes with its Hero slider (headline and 4 slides): change them in Admin > Pages > Home > Edit. A featured project or team member that is not in the database yet is left out of the page until you add it in the admin (Projects, Team). The Privacy Policy text is a plain starting text: read it and change it in Admin > Pages before you rely on it.

`db:seed` creates the 5 roles and the **Super Admin**. The login is fixed in **`/var/www/html/residential/backend/database/seeders/SuperAdminSeeder.php`** (email `admin@admin.test`, password in the `PASSWORD` line): nothing about it lives in `.env`. The user is created once, so running `db:seed` again never resets a password. **Sign in at `/admin` and change the password (Users) right away** on any server people can reach.

### 7.4 Permissions & cache

```bash
# Run on: SERVER      Folder: /var/www/html/residential/backend
cd /var/www/html/residential/backend
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
sudo chmod o+rx /var/www /var/www/html /var/www/html/residential /var/www/html/residential/backend /var/www/html/residential/backend/public
php artisan optimize
sudo chown -R www-data:www-data storage bootstrap/cache      # artisan above ran as root / your user: hand its files back to PHP-FPM
```

*(Whenever you change `backend/.env` later, run `php artisan optimize:clear && php artisan optimize` in `/var/www/html/residential/backend`.)*

---

## Step 8. Queue worker (Supervisor) and Scheduler (Cron)

### 8.1 Supervisor worker

> Nothing in the code queues a job today, so the site and `/admin` work even without this worker. If this step gives trouble, do Step 9 (Nginx) first and come back.

File: **`/etc/supervisor/conf.d/residential-worker.conf`** (written by the command below, so there is no editor to save in):

```bash
# Run on: SERVER      Folder: any (every path in the block is a full path)
sudo apt install -y supervisor              # does nothing if Step 3 already installed it
sudo systemctl enable --now supervisor      # must be running before the commands below

sudo tee /etc/supervisor/conf.d/residential-worker.conf > /dev/null <<'EOF'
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
EOF

sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status
```

`status` must show `residential-worker:residential-worker_00   RUNNING`. If it shows `FATAL` or `BACKOFF`, read the error with:

```bash
# Run on: SERVER      Folder: /var/www/html/residential/backend
cd /var/www/html/residential/backend
sudo tail -30 storage/logs/worker.log
sudo -u www-data php artisan queue:work redis --once
```

(Usual causes: wrong `DB_*` / Redis values in `backend/.env`, or `storage/` not owned by `www-data`: run Step 7.4 again.)

### 8.2 Cron scheduler (`crm:remind`)

The scheduler runs `php artisan schedule:run` every minute as `www-data`. One command adds the line to the `www-data` crontab (safe to run twice: it never duplicates the line):

```bash
# Run on: SERVER      Folder: any (the cron line itself does the cd into /var/www/html/residential/backend)
( sudo crontab -u www-data -l 2>/dev/null | grep -v 'schedule:run'; echo '* * * * * cd /var/www/html/residential/backend && php artisan schedule:run >> /dev/null 2>&1' ) | sudo crontab -u www-data -
sudo crontab -u www-data -l          # must print the line above
```

---

## Step 9. Nginx (single domain `test.residential.lan` for Backend + Frontend)

Because both Backend (`/admin/login`, `/api/v1/...`, `/storage/...`, `/admin-ui/...`) and Frontend (`/`) share **`http://test.residential.lan`**, configure **one** Nginx site that sends backend paths to PHP-FPM and everything else (including Next.js's own `/api/revalidate`, `/api/form/*`, `/api/inquiry`, `/api/news`) to Next.js on `127.0.0.1:3000`. **Port 3000 already used on this machine?** Pick a free port (Step 11, "If port 3000 is already used"), then run the `sed` right after the block below to put that number in `proxy_pass`.

File: **`/etc/nginx/sites-available/residential`** (written by the command below, so there is no editor to save in and no stray letter can get into line 1):

```bash
# Run on: SERVER      Folder: any
sudo tee /etc/nginx/sites-available/residential > /dev/null <<'EOF'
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
EOF
```

Only when the frontend port is **not** 3000 (the number you will put in `WEB_PORT` in Step 11):

```bash
# Run on: SERVER      Folder: any
WEB_PORT=3010      # your free port
sudo sed -i "s#proxy_pass http://127.0.0.1:[0-9]*;#proxy_pass http://127.0.0.1:${WEB_PORT};#" /etc/nginx/sites-available/residential
grep -n proxy_pass /etc/nginx/sites-available/residential      # must show your port
```

Enable and reload Nginx:

```bash
# Run on: SERVER      Folder: any
sudo ln -sf /etc/nginx/sites-available/residential /etc/nginx/sites-enabled/residential
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t                      # must say: syntax is ok / test is successful
sudo systemctl reload nginx
```

Verify the backend is reachable through Nginx **before** building the frontend:

```bash
# Run on: SERVER      Folder: any
curl -i http://test.residential.lan/api/v1/ping        # must return 200 + JSON
curl -I http://test.residential.lan/admin/login        # must return 200
curl -I http://test.residential.lan/admin-ui/admin.css # must return 200 text/css
```

---

## Step 10. Import Pilestone database & media (before building frontend)

Copy your local Pilestone database dump **and** the image files to the server. They are two separate things:

- The **database** stores only the image *paths* (for example `pilestone/images/hero-foundation.webp`).
- The **image files** live in `backend/storage/app/public/` (logos, favicon, brochure, everything in `pilestone/`). Git ignores that whole folder (its `.gitignore` is `*`), so `git clone` does **not** bring them. If you import only the database and skip the `rsync` below, the pages load but every image is broken.

Replace `user@server` with your SSH login, for example `root@<SERVER_LAN_IP>`.

```bash
# Run on: YOUR PC      Folder: /var/www/html/residential   (your project folder on your PC: the folder that contains backend/ and frontend/)
cd /var/www/html/residential
mysqldump -u root -p pilestonebd > pilestonebd.sql
scp pilestonebd.sql user@server:/tmp/pilestonebd.sql
rsync -av backend/storage/app/public/ user@server:/var/www/html/residential/backend/storage/app/public/
```

Then on the server:

```bash
# Run on: SERVER      Folder: /var/www/html/residential/backend
cd /var/www/html/residential/backend
mysql -u residential -p pilestonebd < /tmp/pilestonebd.sql
rm -f /tmp/pilestonebd.sql
php artisan migrate --force        # migrations newer than the dump (for example: the permissions of the built-in roles). Nothing to do if there are none.
php artisan storage:link           # "link already exists" is fine
sudo chown -R www-data:www-data /var/www/html/residential/backend/storage
php artisan optimize:clear && php artisan optimize
```

Check the images (all four must pass):

```bash
# Run on: SERVER      Folder: any
find /var/www/html/residential/backend/storage/app/public -type f | wc -l            # must equal the same command on your PC (run it in /var/www/html/residential/backend/storage/app/public there)
ls -l /var/www/html/residential/backend/public/storage                                # must be a link -> /var/www/html/residential/backend/storage/app/public
curl -I http://test.residential.lan/storage/pilestone/images/hero-foundation.webp     # must return 200 (image/webp)
curl -s http://test.residential.lan/api/v1/layout | sed 's#\\/#/#g' | grep -oE 'http://[^"]*/storage/[^"]*' | head -3     # the URLs must start with http://test.residential.lan/storage/
```

Then hard-refresh the browser (`Ctrl`+`Shift`+`R`). Still broken? See "Images broken after importing the database" in Common problems.

> After the import, the `/admin` logins are the ones from your PC's database (the admin seeded in Step 7.3 is replaced).

### 10.1 Upload only the new images / files from your PC (any time later)

Use this after you added or changed pictures or PDFs on your PC (the `/admin` uploads, hero slides, brochure) and the server shows the old ones or broken images. It copies **files only**: the database is not touched. The server must also have the matching database rows (the paths), so for a new page or slide either import the database (Step 10) or enter the same content in the server's `/admin`.

The server here is `root@192.168.100.45`. `rsync` asks for the root password of the server (the same one you use for `ssh root@192.168.100.45`). Run the dry run first: it only lists what would be copied.

```bash
# Run on: YOUR PC      Folder: /var/www/html/residential   (the folder that contains backend/ and frontend/)
cd /var/www/html/residential

# 1) Dry run: lists the files that would be copied, copies nothing
rsync -avhn --itemize-changes backend/storage/app/public/ root@192.168.100.45:/var/www/html/residential/backend/storage/app/public/

# 2) The real copy (only new / changed files are sent; the owner is set to www-data on arrival)
rsync -avh --progress --chown=www-data:www-data --chmod=D755,F644 backend/storage/app/public/ root@192.168.100.45:/var/www/html/residential/backend/storage/app/public/
```

Only one folder changed (faster)? Copy just that folder, for example `pilestone/`:

```bash
# Run on: YOUR PC      Folder: /var/www/html/residential
cd /var/www/html/residential
rsync -avh --progress --chown=www-data:www-data --chmod=D755,F644 backend/storage/app/public/pilestone/ root@192.168.100.45:/var/www/html/residential/backend/storage/app/public/pilestone/
```

This release's new pictures only (the 19 equipment card pictures and the default share image), nothing else is sent:

```bash
# Run on: YOUR PC      Folder: /var/www/html/residential
cd /var/www/html/residential
rsync -avh --progress --chown=www-data:www-data --chmod=D755,F644 backend/storage/app/public/pilestone/images/equipment/ root@192.168.100.45:/var/www/html/residential/backend/storage/app/public/pilestone/images/equipment/
rsync -avh --progress --chown=www-data:www-data --chmod=F644 backend/storage/app/public/pilestone/images/share-default.webp root@192.168.100.45:/var/www/html/residential/backend/storage/app/public/pilestone/images/share-default.webp
```

If the server says `rsync: mkdir ... failed: No such file or directory` for the first line, the `equipment/` folder does not exist there yet: run `ssh root@192.168.100.45 "mkdir -p /var/www/html/residential/backend/storage/app/public/pilestone/images/equipment"` once on your PC, then repeat the `rsync`.

Then check on the server (no restart, no rebuild needed for pictures):

```bash
# Run on: SERVER      Folder: any
ls -l /var/www/html/residential/backend/public/storage                                # must be a link -> /var/www/html/residential/backend/storage/app/public (if missing: Step 10, "php artisan storage:link")
find /var/www/html/residential/backend/storage/app/public -type f | wc -l            # at least the number on your PC (more is fine: files uploaded on the server itself)
ls -l /var/www/html/residential/backend/storage/app/public | head                     # owner must be www-data
curl -I http://test.residential.lan/storage/pilestone/images/hero-foundation.webp     # must return 200 (image/webp)
```

Then hard-refresh the browser (`Ctrl`+`Shift`+`R`).

- **Never add `--delete`** to these commands: it would remove files that exist only on the server (for example pictures uploaded in the server's own `/admin`).
- `Permission denied (publickey,password)` = wrong password or root login by password is disabled on the server; use the login your admin gave you (`user@192.168.100.45`): then the target folder must be writable for that user, or copy into `/tmp/media/` first and move the files with `sudo` on the server.
- No password prompt each time: run once on your PC, any folder: `ssh-copy-id root@192.168.100.45`.

---

## Step 11. Frontend setup (`frontend/`)

File: **`/var/www/html/residential/frontend/.env.production`** (written by the command below). Note `http://` with `//`, and `/api/v1` at the end of `API_URL`. `REVALIDATE_SECRET` is copied from `backend/.env`, so both sides always match (Step 7.2 must be done first):

```bash
# Run on: SERVER      Folder: /var/www/html/residential/frontend
cd /var/www/html/residential/frontend
SECRET=$(grep '^REVALIDATE_SECRET=' ../backend/.env | cut -d= -f2-)

cat > .env.production <<EOF
API_URL=http://test.residential.lan/api/v1
NEXT_PUBLIC_SITE_URL=http://test.residential.lan
REVALIDATE_SECRET=${SECRET}
NEXT_IMAGE_ALLOW_LOCAL=1
NEXT_PUBLIC_TURNSTILE_SITE_KEY=
EOF

grep -nE '^(API_URL|NEXT_PUBLIC_SITE_URL|NEXT_IMAGE_ALLOW_LOCAL)=' .env.production      # check what was saved
```

What the values mean:

- `WEB_PORT`, `WEB_NAME` — **not** in this file: they go in **`/var/www/html/residential/frontend/.env`** (see the next box), and only when 3000 is taken. Without them the site uses port 3000 and the PM2 name `residential-web`.
- `API_URL` — Laravel API endpoint (**with** `/api/v1`).
- `NEXT_PUBLIC_SITE_URL` — public site URL.
- `REVALIDATE_SECRET` — must match `REVALIDATE_SECRET` in `backend/.env`.
- `NEXT_IMAGE_ALLOW_LOCAL=1` — required on `test.residential.lan` / LAN IPs so `next/image` may load `/storage/...` from a local address.
- `NEXT_PUBLIC_TURNSTILE_SITE_KEY` — optional Cloudflare Turnstile site key.

**Port 3000 already used, or another site already runs in PM2 as `residential-web`?** (e.g. this project is deployed a second time on a machine that already has one.) Do this **before** the first `pm2 start`: choose a free port and a process name nobody uses, and write them into **`/var/www/html/residential/frontend/.env`** (`ecosystem.config.js` reads only this file for them). Otherwise the new app would fail with `EADDRINUSE ... :3000`, or PM2 would take over the other site's process because the name is the same.

```bash
# Run on: SERVER      Folder: /var/www/html/residential/frontend
cd /var/www/html/residential/frontend
pm2 status                                    # names already taken (do not reuse them)
ss -ltn | grep -E ':(3000|3010)\b'          # a line = that port is taken. Try the next number until nothing is printed
touch .env
sed -i -e '/^WEB_PORT=/d' -e '/^WEB_NAME=/d' .env
printf 'WEB_PORT=3010\nWEB_NAME=pilestone-web\n' >> .env
grep -nE '^WEB_' .env              # WEB_PORT=3010 and WEB_NAME=pilestone-web
```

Then do the `sed` in the Nginx step (same port), and use your `WEB_NAME` wherever this guide says `residential-web` (`pm2 restart`, `pm2 logs`, the update commands).

Build and start with PM2:

```bash
# Run on: SERVER      Folder: /var/www/html/residential/frontend
cd /var/www/html/residential/frontend
rm -rf .next
npm ci
npm run build
pm2 start ecosystem.config.js     # must run in this folder: the file name is relative
pm2 save
pm2 startup                       # copy and run the sudo command it prints
```

Check:

```bash
# Run on: SERVER      Folder: any
pm2 status                                    # residential-web (or your WEB_NAME)  online
curl -I http://test.residential.lan           # 200 OK
```

Already started on the wrong port or name? `pm2 restart` keeps the old settings. Delete **only your own** process (name from `pm2 status`, never the other site's), fix `frontend/.env`, and start again:

```bash
# Run on: SERVER      Folder: /var/www/html/residential/frontend
cd /var/www/html/residential/frontend
pm2 delete pilestone-web           # YOUR WEB_NAME only
pm2 start ecosystem.config.js && pm2 save
curl -I http://127.0.0.1:3010      # 200 OK, straight from the app (your WEB_PORT, no Nginx)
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
- [ ] If the robot check is on (section "Turn on the robot check" below): the curl in its step 4 answers `captcha` and the Contact form still says "Thank you" in the browser
- [ ] `http://test.residential.lan/admin/roles` (Super Admin) lists the 5 built-in roles, and opening Admin shows its permissions ticked
- [ ] `http://test.residential.lan/admin/pages` has a **New page** button (Super Admin). Roles that existed before the button (Admin, Content Editor) only get it after a Super Admin ticks **Pages → Create** (and **Delete**) for them on `http://test.residential.lan/admin/roles`. In the form, **Show in menu** lists the items of `/admin/menu-items`, so make the menu item first or let the form make it
- [ ] **Brochure button** (needs the frontend rebuild of the Update procedure, no migration): on `http://test.residential.lan/admin/site-settings`, tab **Brochure**, upload a PDF (up to 25 MB; stored in `/var/www/html/residential/backend/storage/app/public/documents`) and **Save settings**. The tab has two switches, **Show in the top bar (header)** and **Show in the slide-out menu (sidebar)**: both on by default, each can be turned off on its own. A **Brochure** button / menu link then shows on `http://test.residential.lan`, and `http://test.residential.lan/brochure` shows the PDF with **Open in new tab** and **Download PDF** (with both switches off the page still opens for anyone with the link). Without a PDF there is no button and `/brochure` is 404. A role needs **Site settings → Edit** and **Pictures and files** (uploads) to change it
- [ ] `sudo supervisorctl status` shows `residential-worker` `RUNNING`, and `pm2 status` shows `residential-web` `online` (both commands: any folder)

---

## Turn on the robot check (Cloudflare Turnstile) for the website forms

The robot check protects every public form: the Contact Us / Landowners / Clients forms, the "Interested?" form on a project page and the job application form. It is **off** until both keys below are set, so the site works without it. Every visitor sees the small Cloudflare box check them (then "Success!"); a doubtful visitor gets a tick box to press. To make it invisible for everyone who is not doubtful, change `appearance: "always"` to `"interaction-only"` in `/var/www/html/residential/frontend/src/components/forms/useTurnstile.tsx` and rebuild the frontend. A form sent without a passed check is refused with a message and creates no lead.

**Both keys are needed.** With only the secret (backend) every form says "Please confirm you are not a robot", because the page sends no token. With only the site key (frontend) the check is drawn but the server accepts everything.

1. **Get the two keys** (in your browser, no commands): Cloudflare dashboard > **Turnstile** > **Add widget**. Hostnames: the real domain (for example `pilestone.com` and `www.pilestone.com`). Widget mode: **Managed**. Cloudflare shows a **Site Key** (public) and a **Secret Key** (private: never put it in git or send it in a chat). A Cloudflare account is enough, the domain does not have to use Cloudflare DNS. To only try it, Cloudflare's published test keys work on any address: site key `1x00000000000000000000AA` and secret `1x0000000000000000000000000000000AA` (always pass), or `2x0000000000000000000000000000000AA` as the secret (always refuse).

2. **Backend: the secret key.** The command asks for the key without showing it:

```bash
# Run on: SERVER      Folder: /var/www/html/residential/backend
cd /var/www/html/residential/backend
grep -q '^TURNSTILE_SECRET=' .env || echo 'TURNSTILE_SECRET=' >> .env     # older .env files do not have the line
read -rsp 'Turnstile SECRET key: ' TS; echo
sed -i "s|^TURNSTILE_SECRET=.*|TURNSTILE_SECRET=${TS}|" .env
grep -c '^TURNSTILE_SECRET=.' .env      # must print 1
php artisan optimize:clear && php artisan optimize
sudo chown -R www-data:www-data storage bootstrap/cache      # artisan above ran as you: hand its files back to PHP-FPM
```

3. **Frontend: the site key.** It is written into the pages when the frontend is **built**, so rebuild after setting it:

```bash
# Run on: SERVER      Folder: /var/www/html/residential/frontend
cd /var/www/html/residential/frontend
grep -q '^NEXT_PUBLIC_TURNSTILE_SITE_KEY=' .env.production || echo 'NEXT_PUBLIC_TURNSTILE_SITE_KEY=' >> .env.production
read -rp 'Turnstile SITE key: ' TK
sed -i "s|^NEXT_PUBLIC_TURNSTILE_SITE_KEY=.*|NEXT_PUBLIC_TURNSTILE_SITE_KEY=${TK}|" .env.production
grep -c '^NEXT_PUBLIC_TURNSTILE_SITE_KEY=.' .env.production      # must print 1
rm -rf .next && npm run build && pm2 restart residential-web
```

4. **Check it.** A form sent without a token must now be refused (this sends nothing to the team and creates no lead):

```bash
# Run on: SERVER or YOUR PC      Folder: any
curl -s -X POST http://test.residential.lan/api/v1/forms/contact/submit -H 'Accept: application/json' -H 'Content-Type: application/json' -d '{"name":"x","email":"a@b.co","message":"x"}'
# must contain:  "captcha":["Please confirm you are not a robot and try again."]
```

   Then open `http://test.residential.lan/contact/contact-us` in a browser and send the form: it must still say "Thank you". Do the same once on a project page ("Interested?") and on a job page (Apply).

5. **Turn it off again:** empty both lines (`TURNSTILE_SECRET=` in **`/var/www/html/residential/backend/.env`**, `NEXT_PUBLIC_TURNSTILE_SITE_KEY=` in **`/var/www/html/residential/frontend/.env.production`**), then repeat the `optimize` command of step 2 and the rebuild of step 3.

If Cloudflare cannot be reached for a moment, the visitor is asked to try again; the site never shows a server error for it.

---

## Going live on a real domain with HTTPS later

When moving from `http://test.residential.lan` to a public domain (e.g. `https://pilestone.com` on the same single-domain layout), do these in order. Replace `pilestone.com` with your domain.

1. Point the DNS `A` record of the domain to the server IP, then change `server_name` in **`/etc/nginx/sites-available/residential`** and get the certificate:
   ```bash
   # Run on: SERVER      Folder: any
   sudo sed -i 's/server_name test.residential.lan;/server_name pilestone.com www.pilestone.com;/' /etc/nginx/sites-available/residential
   sudo nginx -t && sudo systemctl reload nginx
   sudo apt install -y certbot python3-certbot-nginx
   sudo certbot --nginx -d pilestone.com -d www.pilestone.com
   ```
2. Backend, file **`/var/www/html/residential/backend/.env`**: `APP_URL` and `FRONTEND_URL` to `https://pilestone.com`, `SESSION_SECURE_COOKIE=true`:
   ```bash
   # Run on: SERVER      Folder: /var/www/html/residential/backend
   cd /var/www/html/residential/backend
   sed -i -e 's|^APP_URL=.*|APP_URL=https://pilestone.com|' \
          -e 's|^FRONTEND_URL=.*|FRONTEND_URL=https://pilestone.com|' \
          -e 's|^SESSION_SECURE_COOKIE=.*|SESSION_SECURE_COOKIE=true|' .env
   php artisan optimize:clear && php artisan optimize
   ```
3. Frontend, file **`/var/www/html/residential/frontend/.env.production`**: `API_URL` and `NEXT_PUBLIC_SITE_URL` to the domain, and **remove** `NEXT_IMAGE_ALLOW_LOCAL=1`, then rebuild:
   ```bash
   # Run on: SERVER      Folder: /var/www/html/residential/frontend
   cd /var/www/html/residential/frontend
   sed -i -e 's|^API_URL=.*|API_URL=https://pilestone.com/api/v1|' \
          -e 's|^NEXT_PUBLIC_SITE_URL=.*|NEXT_PUBLIC_SITE_URL=https://pilestone.com|' \
          -e '/^NEXT_IMAGE_ALLOW_LOCAL=/d' .env.production
   rm -rf .next && npm run build && pm2 restart residential-web
   ```

---

## Update procedure (every release)

```bash
# Run on: SERVER      Folder: starts in /var/www/html/residential, then moves into backend/ and frontend/ (the block does every cd itself)
cd /var/www/html/residential
git pull

# 1. Backend (always backend/, never backend-old/)
cd /var/www/html/residential/backend
php artisan down --retry=60
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear && php artisan optimize
sudo chown -R www-data:www-data storage bootstrap/cache      # artisan ran as root / your user: hand its files back to PHP-FPM
php artisan queue:restart
php artisan up

# 2. Frontend (only when frontend/ or .env.production changed)
cd /var/www/html/residential/frontend
npm ci && rm -rf .next && npm run build
pm2 restart residential-web
```

If a command fails between `php artisan down` and `php artisan up`, the site stays in maintenance mode: fix the error, then run `php artisan up` in `/var/www/html/residential/backend`.

The `npm ci` warnings `npm warn ERESOLVE overriding peer dependency ... eslint` are harmless (eslint 10 against plugins that list eslint 9): npm continues and installs. Only a line starting with `npm error` is a failure.

The frontend build takes a few minutes and needs about 2 GB of free memory (RAM + swap). If your SSH window closes while it runs (`client_loop: send disconnect: Broken pipe`) the build is killed half way: start it so that it survives a dropped connection, then watch the log:

```bash
# Run on: SERVER      Folder: any (the block moves into /var/www/html/residential/frontend itself)
cd /var/www/html/residential/frontend
nohup bash -c 'npm ci && rm -rf .next && npm run build && pm2 restart residential-web' > /tmp/frontend-build.log 2>&1 &
tail -f /tmp/frontend-build.log          # Ctrl+C leaves the log, the build keeps running; the last line must be the pm2 table with residential-web "online"
```

Pictures and PDFs you uploaded on your PC are **not in git**, so `git pull` does not bring them: copy them with Step 10.1 (`rsync` from your PC).

**Once, for the "Our Equipment" picture cards** (this release): the page shows its equipment as small picture cards instead of a plain list. The 19 pictures are in `/var/www/html/residential/backend/storage/app/public/pilestone/images/equipment/` (not in git): copy them first with Step 10.1 (the whole-folder `rsync` already includes them). Then, once on each database (your PC and the server), a command rewrites the list on the page. It only touches the page `our-equipment`, can be run again without harm, and `--dry-run` shows what it would do without saving:

```bash
# Run on: SERVER      Folder: /var/www/html/residential/backend   (on your PC: the same folder there, without sudo)
cd /var/www/html/residential/backend
php artisan pages:equipment-cards --dry-run
php artisan pages:equipment-cards
sudo chown -R www-data:www-data /var/www/html/residential/backend/storage      # artisan ran as root / your user
php artisan optimize:clear && php artisan optimize
```

In `/admin` → Pages → Our Equipment each card can be edited: its picture, name, small label and text, and the whole block can be set to 3 or 4 cards per row. The frontend needs the rebuild of the Update procedure (new card style).

---

## Backups

Daily database dump (02:00) into `/backup/` and daily copy of the uploaded media (03:00) into `/backup/storage/`. One command adds both lines to the root crontab (safe to run twice):

```bash
# Run on: SERVER      Folder: any
sudo mkdir -p /backup/storage
( sudo crontab -l 2>/dev/null | grep -v -e 'mysqldump residential' -e 'mysqldump pilestonebd' -e '/backup/storage/'; cat <<'EOF'
0 2 * * * mysqldump pilestonebd | gzip > /backup/pilestonebd-$(date +\%F).sql.gz
0 3 * * * rsync -a /var/www/html/residential/backend/storage/app/public/ /backup/storage/
EOF
) | sudo crontab -
sudo crontab -l          # must show both lines
```

---

## Common problems

Unless a row says otherwise: `php artisan ...` runs in `/var/www/html/residential/backend`, and `npm ...` / `pm2 start` run in `/var/www/html/residential/frontend`.

| Symptom | Cause / fix |
|---|---|
| Admin login loops / `419 Page Expired` on `http://test.residential.lan/admin/login` | `SESSION_SECURE_COOKIE` is `true` on plain HTTP, or `APP_URL` has `/api/v1`. Set `APP_URL=http://test.residential.lan` and `SESSION_SECURE_COOKIE=false` in `backend/.env` (the `sed` pattern near the top of this guide), then `php artisan optimize:clear && php artisan optimize` |
| Admin login page has no CSS (unstyled HTML) | `curl -I http://test.residential.lan/admin-ui/admin.css` must return `200 text/css`. Check the `location ^~ /admin-ui/` block in `/etc/nginx/sites-available/residential` and make sure `APP_URL` in `backend/.env` has **no** `/api/v1` |
| Invalid URL error on `npm run build` (`http:test.residential.lan...`) | Missing `//` after `http:`. Must be `API_URL=http://test.residential.lan/api/v1` in `frontend/.env.production` |
| `npm run build` fails with `ENOTFOUND test.residential.lan` or `fetch failed` | Add `127.0.0.1 test.residential.lan` to `/etc/hosts` on the server (Step 0) and verify `curl http://test.residential.lan/api/v1/ping` returns `200` before building |
| Contact form / inquiry / revalidate returns 404 | Nginx sent all `/api/*` to Laravel. Only `/api/v1/*` and `/api/user` should go to Laravel (Step 9), so `/api/form/*`, `/api/inquiry`, `/api/news`, `/api/revalidate` reach Next.js |
| Images broken after importing the database (page loads, every picture is missing) | The database holds only the image **paths**. The files are not in git (`backend/storage/app/public/` is git-ignored): copy them from your PC (Step 10.1: `rsync` to `root@192.168.100.45`), then run in `/var/www/html/residential/backend`: `php artisan storage:link`, `sudo chown -R www-data:www-data storage`, `php artisan optimize:clear && php artisan optimize`. Only **some** pictures missing (for example the home hero slides in `storage/app/public/home/`)? The copy was partial (only one folder): run the whole-folder `rsync` of Step 10.1, it adds what is missing and never deletes anything on the server. Test one file: `curl -I http://test.residential.lan/storage/pilestone/images/hero-foundation.webp`. `404` = file not copied or `public/storage` link missing. `403` = permissions (Step 7.4). `200` but the site still shows no images = look at the address of a broken image in the browser: it starts with `http://localhost:8000/...` -> `APP_URL` in `backend/.env` is wrong or stale (fix it, then `php artisan optimize:clear && php artisan optimize`); it is a failing `/_next/image?...` (400/500) -> see the next row |
| Images broken (`/_next/image` 400 / invalid src) | Ensure `APP_URL=http://test.residential.lan` (no `/api/v1`) in `backend/.env`, `php artisan storage:link` was run, `127.0.0.1 test.residential.lan` is in `/etc/hosts` of the server (Step 0: Next.js fetches the image from there), and `NEXT_IMAGE_ALLOW_LOCAL=1` is in `frontend/.env.production` before `npm run build` (then `pm2 restart residential-web`) |
| Sidebar empty after login | The user has no role, or the role has no permissions yet. No role: `php artisan tinker` -> `App\Models\User::where('email','...')->first()->assignRole('Super Admin');` -> `php artisan permission:cache-reset`. Role without permissions (a database imported from before the Roles page): `php artisan migrate --force` gives the built-in roles their starting permissions; or tick them on `/admin/roles` as Super Admin |
| Saving a page in `/admin` says `Please fix the highlighted fields.` | At least one field is invalid; the red message under each field says which one (open the collapsed sections, and the **SEO** part at the bottom). On the Home page, `The link field must be a valid URL.` under the **Businesses** links came from an old rule that refused site paths like `/about-us/our-services`: get the fixed code with the Update procedure (backend only, no frontend rebuild) |
| `nginx -t`: `unknown directive "oserver"` (or any other stray letters in line 1) | Something got typed into the file while editing it with an editor (in `nano` the plain letter `o` types an `o`; saving is `Ctrl`+`O`). Write the file again with the `sudo tee` command of Step 9, or fix the one line: `sudo sed -i --follow-symlinks '1s/^oserver/server/' /etc/nginx/sites-available/residential`, then `sudo nginx -t && sudo systemctl reload nginx` |
| `supervisorctl`: `unix:///var/run/supervisor.sock no such file`, or the worker is not listed | Supervisor is not running: `sudo systemctl enable --now supervisor`, then redo Step 8.1 (the file is written with `sudo tee`, nothing to save in an editor) |
| `Failed to enable unit: Unit file supervisor.service does not exist` | Supervisor is not installed (the `apt install` line of Step 3 stopped early). `sudo apt update && sudo apt install -y supervisor`. If apt says `Unable to locate package`: `sudo add-apt-repository -y universe && sudo apt update`, then install again. Then `sudo systemctl enable --now supervisor` |
| 502 Bad Gateway | On `/admin` or `/api/v1`: check `sudo systemctl status php8.3-fpm` and `/run/php/php8.3-fpm.sock`. On `/`: check `pm2 status` (`127.0.0.1:3000`, or your `WEB_PORT`, which must match `proxy_pass` in `/etc/nginx/sites-available/residential`) |
| 500 error on `/admin` or `/api/v1`, no details on screen | Read the newest file in `/var/www/html/residential/backend/storage/logs/` (`laravel.log` or `laravel-YYYY-MM-DD.log`, see the file table at the top). A `Permission denied` there means `storage/` belongs to the wrong user: run Step 7.4 again |
| Plain page `Server Error` (Laravel's 500) but the log has no new line for it | PHP-FPM (`www-data`) could not write the log, so the error vanished. Run on the server, any folder: `ls -l /var/www/html/residential/backend/storage/logs/`. A log file owned by `root` (made by an `artisan` command run as root) is the cause. Fix, any folder: `sudo chown -R www-data:www-data /var/www/html/residential/backend/storage /var/www/html/residential/backend/bootstrap/cache`. Repeat the page request: the real error now appears in the log. Prevent it by running that `chown` after every `artisan` run as root (it is already in the Update procedure) |
| A visitor says a website form (contact, project inquiry, job application) shows `You have already contacted us with this email address` (or `... sent an inquiry about this project ...`, `... applied for this position ...`) | By design: one e-mail address can send one enquiry of each kind in 30 days, whatever the message says. The first one is already in **Admin > Leads** (a job application, under the job's applications). Gmail addresses are compared without dots and without a `+tag`, so `a.b+x@gmail.com` is `ab@gmail.com`. A form with no e-mail (optional on the project inquiry) is compared by phone number. Another project, another job, or another kind of form is always allowed. The window is `DAYS` in `/var/www/html/residential/backend/app/Support/DuplicateLead.php`; to let one visitor in again, delete their earlier lead in **Admin > Leads** |
| Admin upload (Brochure PDF, video, picture) says `The file could not be uploaded.` or `Something went wrong (413)` | The file is bigger than the server lets through. PHP's own default is 2 MB. **`/var/www/html/residential/backend/public/.user.ini`** is in git and raises PHP to 64 MB for PHP-FPM, so a `git pull` is enough; PHP re-reads it within 5 minutes. The web server has its own limit: **`client_max_body_size 64M;`** in **`/etc/nginx/sites-available/residential`** (Step 9); without it nginx answers `413` before PHP is asked. Check with `grep -n client_max_body_size /etc/nginx/sites-available/residential`. The brochure PDF itself may not be over 25 MB (the admin says so in the browser). The built-in `php artisan serve` on a PC ignores `.user.ini`: raise `upload_max_filesize` and `post_max_size` in `/etc/php/8.2/cli/php.ini` there |
| A form says `The security check could not load. Please reload the page and try again.` | The Turnstile widget refused to start. The usual cause is the address you are on missing from the widget's **Hostnames** list (Cloudflare dashboard > Turnstile > your widget > Settings; the browser console shows `Error: 110200`): add `pilestone.com`, `www.pilestone.com` (and `localhost` for local work). Otherwise the site key is wrong, or an ad-blocker / firewall blocks `challenges.cloudflare.com`. Reload after the change |
| Every website form says `Please confirm you are not a robot and try again.` | `TURNSTILE_SECRET` is set in **`/var/www/html/residential/backend/.env`** but the frontend was built without `NEXT_PUBLIC_TURNSTILE_SITE_KEY` (so no token is sent), or the two keys belong to different widgets, or the secret is wrong / the visitor's domain is not in the widget's hostname list. Check both lines (`grep -c` in the section "Turn on the robot check"), rebuild the frontend, or empty `TURNSTILE_SECRET` to switch the check off |
| `git pull` / `git clone` / `composer install` / `npm ci` fails with `Could not resolve host: github.com` (or `packagist.org`, `registry.npmjs.org`) | The server cannot turn names into addresses (DNS), or it has no internet at all. Not a git or project problem. Run on the server, any folder: `ping -c 2 8.8.8.8` (internet?) and `getent hosts github.com` (DNS?). **Ping works, `getent` prints nothing** = DNS is missing: `ip -br a` shows the network card name (for example `ens18`), then `sudo resolvectl dns ens18 8.8.8.8 1.1.1.1` and repeat `getent hosts github.com` (it must print an address; the setting is lost at reboot). Make it permanent, any folder: `sudo mkdir -p /etc/systemd/resolved.conf.d && printf '[Resolve]\nDNS=8.8.8.8 1.1.1.1\n' | sudo tee /etc/systemd/resolved.conf.d/dns.conf && sudo systemctl restart systemd-resolved`. **Ping fails too** = no way out to the internet: `ip route` must show a `default via <router-ip>` line; if not, the cable, the router or the server's network setting is the cause (ask whoever runs the office network). A router or firewall that blocks `github.com` also gives this error; then ask for it to be allowed, or copy the code from your PC with `rsync` instead of `git pull` |
| SSH window closes during `npm ci` / `npm run build` (`client_loop: send disconnect: Broken pipe`), the build never finishes | The connection dropped (idle timeout, Wi-Fi, or the server ran out of memory and froze) and the shell killed the build. `npm ci` deletes `node_modules` first, so after a kill the folder is incomplete: the running site can error until a build finishes. Check memory, any folder: `free -h` (need about 2 GB free including Swap) and `sudo dmesg -T \| grep -i -E 'out of memory\|killed process' \| tail -5`. Little RAM and no Swap: add 2 GB, any folder: `sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile && sudo mkswap /swapfile && sudo swapon /swapfile && echo '/swapfile none swap sw 0 0' \| sudo tee -a /etc/fstab`, then `free -h` must show Swap 2.0Gi. Then run the build with `nohup` as shown under the Update procedure (it survives a closed window). On your PC, keep the session alive: `ssh -o ServerAliveInterval=30 -o ServerAliveCountMax=6 root@192.168.100.45` |
