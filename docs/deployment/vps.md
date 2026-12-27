# Deploying ClassFlow to a VPS

This guide deploys ClassFlow on Ubuntu 24.04 with PHP 8.4, MySQL 8, Nginx, Node.js,
and Supervisor.

## Server prerequisites

Install the required packages:

```bash
sudo apt update
sudo apt install -y nginx mysql-server git unzip curl supervisor
sudo apt install -y php8.4-fpm php8.4-mysql php8.4-mbstring php8.4-bcmath \
  php8.4-xml php8.4-curl php8.4-zip php8.4-gd php8.4-intl
```

`php8.4-intl` is required by Filament (`filament/support` in `composer.lock`). The PHP packages
above also provide the remaining production extension requirements from `composer.lock` (for
example `ctype`, `filter`, `hash`, `mbstring`, `openssl`, `session`, `tokenizer`, `fileinfo`,
`dom`, `libxml`, `xmlreader`, `zip`). `supervisor` is installed for the optional queue worker;
`certbot` is installed with the TLS setup below.

Install Composer and Node.js 20 or newer using their official package instructions.

Create an application user and directory:

```bash
sudo adduser classflow
sudo mkdir -p /var/www/classflow
sudo chown -R classflow:classflow /var/www/classflow
```

Clone the repository as the application user:

```bash
sudo -u classflow -H git clone https://github.com/MahmoudNagah999/class-flow.git \
  /var/www/classflow
cd /var/www/classflow
```

## Application configuration

Copy the production environment template and create a secure application key:

```bash
cp .env.production.example .env
php artisan key:generate --force
```

Set `APP_URL`, database credentials, mail settings, cache settings, and queue settings
in `.env`. Never commit `.env` or the generated key.

Keep `APP_TIMEZONE=UTC` in production. Session start and end times are stored in UTC; each
tenant has its own timezone in `tenants.timezone` (default `Africa/Cairo`), and the
application converts stored times to the tenant timezone when displaying them.

Create the database and a least-privileged application account:

```sql
CREATE DATABASE class_flow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'class_flow'@'127.0.0.1' IDENTIFIED BY 'replace-with-a-random-password';
GRANT ALL PRIVILEGES ON class_flow.* TO 'class_flow'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Install dependencies and prepare the application:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan storage:link --force
php artisan migrate --force
php artisan optimize
```

Set ownership and permissions:

```bash
sudo chown -R classflow:www-data /var/www/classflow
sudo chmod -R ug+rwx /var/www/classflow/storage /var/www/classflow/bootstrap/cache
```

## First platform owner

After the migrations have run, create the first platform owner for the `/platform` panel:

```bash
php artisan platform:create-owner
```

The command prompts for a name, a unique e-mail address, and a password of at least 8
characters. It creates a platform admin account without a workspace. Keep the credentials out
of Git and out of the repository.

## Nginx

Create `/etc/nginx/sites-available/classflow`:

```nginx
server {
    listen 80;
    server_name classflow.example.com;
    root /var/www/classflow/public;

    add_header X-Content-Type-Options nosniff;
    add_header X-Frame-Options SAMEORIGIN;
    add_header Referrer-Policy strict-origin-when-cross-origin;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param HTTP_PROXY "";
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable the site and configure TLS:

```bash
sudo ln -s /etc/nginx/sites-available/classflow /etc/nginx/sites-enabled/classflow
sudo nginx -t
sudo systemctl reload nginx
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d classflow.example.com
```

After TLS is enabled, set `APP_URL=https://classflow.example.com` in `.env`, then run
`php artisan config:clear` followed by `php artisan optimize`.

## Queue worker (not required yet)

The application currently dispatches no queued jobs, so a queue worker is not required yet.
Do not start the Supervisor program until the first queued job is added. When queued jobs are
introduced, add `/etc/supervisor/conf.d/classflow.conf`:

```ini
[program:classflow-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/classflow/artisan queue:work --sleep=3 --tries=3 --timeout=90
directory=/var/www/classflow
user=classflow
autostart=true
autorestart=true
stopwaitsecs=3600
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/classflow/storage/logs/worker.log
```

Start the worker:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start classflow-worker:*
```

`scripts/deploy.sh` runs `php artisan queue:restart` only when
`/etc/supervisor/conf.d/classflow.conf` exists, so workers load new code after a deployment.

## Scheduled tasks (not required yet)

The application currently registers no scheduled tasks (`routes/console.php` only defines the
`inspire` command), so no cron entry is required yet. When scheduled tasks are added, add this
cron entry for the application user:

```cron
* * * * * cd /var/www/classflow && php artisan schedule:run >> /dev/null 2>&1
```

## Backups

Create the backup directory:

```bash
sudo mkdir -p /var/backups/classflow
sudo chown classflow:classflow /var/backups/classflow
```

As the `classflow` user, store the database credentials for `mysqldump` in
`/home/classflow/.my.cnf` and restrict its permissions:

```bash
cat > /home/classflow/.my.cnf <<'EOF'
[client]
host=127.0.0.1
user=class_flow
password=replace-with-the-database-password
EOF
chmod 600 /home/classflow/.my.cnf
```

Add these cron entries for the `classflow` user:

```cron
0 2 * * * mysqldump --single-transaction class_flow | gzip > /var/backups/classflow/class_flow-$(date +\%F).sql.gz
30 2 * * * tar -czf /var/backups/classflow/storage-app-$(date +\%F).tar.gz -C /var/www/classflow storage/app
45 2 * * * find /var/backups/classflow -type f -mtime +14 -delete
```

Uploaded materials (`storage/app/private/materials`), subscription payment receipts
(`storage/app/private`), and the public disk (`storage/app/public`) are all inside
`storage/app`, so the archive covers all user uploads.

Keep a copy of `.env` (which contains `APP_KEY`) in a password manager or another secure
location off the server. Without `APP_KEY`, encrypted sessions and data cannot be decrypted.
Never commit `.env` or store it with the backups on the server.

The cron entries keep 14 days of daily backups (`-mtime +14`); adjust the retention as needed.

To restore the database and uploads, run as the `classflow` user:

```bash
cd /var/www/classflow
php artisan down
gunzip -c /var/backups/classflow/class_flow-YYYY-MM-DD.sql.gz | mysql -h 127.0.0.1 -u class_flow class_flow
tar -xzf /var/backups/classflow/storage-app-YYYY-MM-DD.tar.gz -C /var/www/classflow
php artisan up
```

If `/home/classflow/.my.cnf` is not present, add `-p` to the `mysql` command and enter the
database password.

## Updates

Run the deployment script as the application user:

```bash
chmod +x scripts/deploy.sh
./scripts/deploy.sh
```

The script puts the application into maintenance mode before it pulls code and installs
dependencies. It brings the site back with `php artisan up` only after every step succeeds.
If a step fails, the site stays in maintenance mode and the script prints instructions; fix
the error, then run `php artisan up` or rerun `./scripts/deploy.sh`.

The script restarts queue workers with `php artisan queue:restart` only when
`/etc/supervisor/conf.d/classflow.conf` exists. Queue workers are not used yet, so the
restart is skipped on the current codebase.

Before deploying, verify the release on staging. For a migration release, take a database
backup (see [Backups](#backups)) and confirm the migration reversibility and downtime
requirements.

## Rollback

Run these commands as the application user to return to a previous commit or tag:

```bash
cd /var/www/classflow
php artisan down
git fetch --tags --force
git log --oneline --decorate -n 10    # choose the target commit or tag
git checkout <tag-or-commit>
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan optimize
```

If the migration is safely reversible, run `php artisan migrate:rollback --force` after
checking out the previous release. When a migration is not safely reversible, restore the
database backup taken before the deployment instead:

```bash
gunzip -c /var/backups/classflow/class_flow-YYYY-MM-DD.sql.gz | mysql -h 127.0.0.1 -u class_flow class_flow
```

Restore uploaded files from the same date only if the release changed or removed them:

```bash
tar -xzf /var/backups/classflow/storage-app-YYYY-MM-DD.tar.gz -C /var/www/classflow
```

Then bring the site back:

```bash
php artisan up
```

`scripts/deploy.sh` runs `git pull --ff-only` and expects a branch, so run `git checkout main`
before the next deployment.

## Verification

After deployment:

```bash
curl -fsS https://classflow.example.com/up
php artisan about
sudo nginx -t
sudo supervisorctl status
```

`sudo supervisorctl status` is only meaningful once the optional queue worker is configured.

For application logs:

```bash
tail -n 100 /var/www/classflow/storage/logs/laravel.log
tail -n 100 /var/log/nginx/error.log
```
