# ClassFlow

ClassFlow is a multi-tenant SaaS for independent teachers. It will cover students, groups,
schedules, attendance, and payments.

This repository contains the Laravel application foundation only: environment configuration,
the Filament application panels, and the testing / static analysis / code style toolchain.

## Stack

- PHP 8.4 (Laravel 13 requires PHP 8.3+)
- Laravel 13
- Filament 5 (teacher panel at `/app`, platform panel at `/platform`)
- MySQL 8
- Pest 5 (tests)
- Larastan 3 / PHPStan 2, level 5 (static analysis)
- Laravel Pint (code style)

## Requirements

- PHP 8.3 or newer with the `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, and `ctype` extensions
- Composer 2
- MySQL 8 (Laravel Herd's MySQL service works on Windows)
- Node.js 20+ (only needed for Vite assets; not required for the panels or tests)

## Local setup

1. Install PHP dependencies:

   ```powershell
   composer install
   ```

2. Create the environment file:

   ```powershell
   copy .env.example .env
   php artisan key:generate
   ```

3. Create the application and test databases (MySQL 8):

   ```sql
   CREATE DATABASE class_flow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE class_flow_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

4. Set the database credentials in `.env`. With a default Laravel Herd MySQL installation
   the user is `root` and the password is `root`. `.env.example` ships with an empty password,
   so update `DB_PASSWORD` to match your local server:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=class_flow
   DB_USERNAME=root
   DB_PASSWORD=root
   ```

5. Run the migrations:

   ```powershell
   php artisan migrate
   ```

6. Create accounts for the Filament panels:

   Teacher panel (`/app`):

   ```powershell
   php artisan make:filament-user
   ```

   The command asks for a name, a unique e-mail address, and a password of at least
   8 characters. A workspace is created automatically for the account. Use it to sign in
   at `/app`.

   Platform owner panel (`/platform`):

   ```powershell
   php artisan platform:create-owner
   ```

   The command asks for a name, a unique e-mail address, and a password of at least
   8 characters. The account is flagged as a platform admin and does not receive a
   workspace. Use it to sign in at `/platform`.

   A local-only account (`admin@classflow.test`) was used to verify the panel during setup.
   Do not rely on it outside your machine; create dedicated accounts with the commands
   above instead.

## Running the application

With Laravel Herd the site is served at <http://class-flow.test> (the value of `APP_URL`).
Alternatively:

```powershell
php artisan serve
```

- Application: <http://localhost:8000>
- Filament teacher panel: <http://localhost:8000/app>
- Filament platform panel: <http://localhost:8000/platform>
- Health of the panels: the login pages are covered by the feature test suite

The application timezone is controlled by `APP_TIMEZONE` (set to `UTC`); session times are
stored in UTC and each workspace has its own timezone. Locales are controlled by
`APP_LOCALE`, `APP_FALLBACK_LOCALE`, and `APP_FAKER_LOCALE`.

## Testing

Tests use Pest with the Laravel plugin. The test suite runs against a dedicated MySQL
database (`class_flow_test`) instead of SQLite so that MySQL-specific behaviour is exercised
during development and in CI.

Trade-off: a MySQL test database is slower to boot than an in-memory SQLite database and
requires a running MySQL server, but it matches the production driver and catches issues
(SQL modes, indexes, collations, JSON columns) that SQLite would hide.

The database connection used by the suite is configured in `phpunit.xml`. Update the
`DB_USERNAME` / `DB_PASSWORD` values there if your local MySQL credentials differ from
`root` / `root`.

## Quality commands

| Command                 | Description                                        |
| ----------------------- | -------------------------------------------------- |
| `composer test`         | Run the Pest test suite                            |
| `composer analyse`      | Run Larastan / PHPStan at level 5                  |
| `composer lint`         | Fix code style with Pint                           |
| `composer lint:check`   | Check code style without modifying files           |
| `composer quality`      | Run `lint:check`, `analyse`, and `test` in order   |

The equivalent direct commands are:

```powershell
php vendor/bin/pest
php vendor/bin/phpstan analyse --no-progress --memory-limit=1G
php vendor/bin/pint --test
php vendor/bin/pint
```

## Continuous integration

`.github/workflows/ci.yml` runs `composer quality` on every push and pull request with
PHP 8.4 and a MySQL 8 service container. The service exposes `class_flow_test` with the
`root` / `root` credentials used by `phpunit.xml`.

The pipeline also builds the Vite assets. A healthy Laravel application exposes its
health endpoint at `/up`.

## Project documentation

- [`docs/architecture/project-structure.md`](docs/architecture/project-structure.md) — folder
  structure and architecture principles
- [`docs/database/erd.md`](docs/database/erd.md) — database entity relationship diagram
- [`docs/deployment/vps.md`](docs/deployment/vps.md) — production deployment and VPS operations

## Security notes

- `.env` is ignored by Git and must never be committed. Share configuration changes through
  `.env.example` only.
- The Filament teacher panel (`/app`) provides login, registration, logout, and password
  reset. Panel access requires an authenticated user with a workspace membership. The
  platform panel (`/platform`) provides login only and is restricted to platform admins.
- Each user can belong to only one workspace. Tenant context is resolved for authenticated
  panel requests; tenant-owned models must use `App\Models\Concerns\BelongsToTenant` to scope
  reads and assign ownership on creation.
