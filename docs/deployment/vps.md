# Deploying ClassFlow to a VPS

This guide deploys ClassFlow on Ubuntu 24.04 with PHP 8.4, MySQL 8, Nginx, Node.js,
and Supervisor.

## Server prerequisites

Install the required packages:

```bash
sudo apt update
sudo apt install -y nginx mysql-server git unzip curl
sudo apt install -y php8.4-fpm php8.4-mysql php8.4-mbstring php8.4-bcmath \
  php8.4-xml php8.4-curl php8.4-zip php8.4-gd
```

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

## Queue worker

Add `/etc/supervisor/conf.d/classflow.conf`:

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

## Scheduled tasks

Add this cron entry for the application user:

```cron
* * * * * cd /var/www/classflow && php artisan schedule:run >> /dev/null 2>&1
```

## Updates

Run the deployment script as the application user:

```bash
chmod +x scripts/deploy.sh
./scripts/deploy.sh
```

Before deploying, verify the release on staging. For a migration release, take a database
backup and confirm the migration reversibility and downtime requirements.

## Verification

After deployment:

```bash
curl -fsS https://classflow.example.com/up
php artisan about
sudo nginx -t
sudo supervisorctl status
```

For application logs:

```bash
tail -n 100 /var/www/classflow/storage/logs/laravel.log
tail -n 100 /var/log/nginx/error.log
```
