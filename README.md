<p align="center"><img src="public/assets/images/weighhub-logo.svg" alt="WeighHub" width="280"></p>

# WeighHub

WeighHub is a generalized weighbridge / weight-scale management web application built with Laravel 13 and PHP 8.5. It records vehicle weighing transactions (gross/tare/net), manages sectors, dealers and products, and produces printable weighment slips and reports.

## Features

- Web dashboard with JWT-backed session login (`WebAuthController`)
- Weight transaction capture and listing (manual and camera-assisted weighing photos)
- Sector, dealer, product and stock-adjustment modules, plus mobile JSON API (`/api/v1`, `/api/v2`)
- Printable invoice/POS/table reports (dompdf)
- Stable public login: `admin@demo.local` / `Demo@12345` (seeded in demo deployments)

## Tech stack

- Laravel 13, PHP 8.5, PostgreSQL, `tymon/jwt-auth`, dompdf, intervention/image
- Blade views with pre-built static assets under `public/assets` (no `@vite()` build step)

## Local development

```bash
composer install
cp deploy/.env.example .env
# set APP_KEY (php artisan key:generate), JWT_SECRET, DB_* pointing to a local PostgreSQL
php artisan migrate --force
php artisan db:seed --force
php artisan serve
```

Static assets and the geo seeders ship in the repository; on a fresh database run the migrations and seeders above before logging in.

## Fleet deployment

Production-style deployment for the on-demand gatekeeper lives in [`deploy/`](deploy/README.md):

- `deploy/docker-compose.yml` — `app` (php-fpm) + `web` (nginx), external `fleet-net`, loopback `127.0.0.1:${WEB_PORT:-8107}:80`
- `deploy/docker-compose.fleet.yml` — image pin, `fleet.managed`/`fleet.slug` labels, resource and log caps
- `deploy/.env.example` — rendered to `deploy/.env` by the fleet
- `deploy/Dockerfile`, `deploy/nginx.conf`, `deploy/php.ini`, `deploy/php-fpm.conf`, `deploy/docker-entrypoint.sh`

Health endpoint: `GET /api/health` → `200 {"ok":true}`.

## Notes

- Outbound integrations (HRM employee sync, SMS gateway, hatchery API) are optional and disabled when their base URL env vars are blank.
- Uploaded weighing photos are stored under `storage/app/public` (persisted via the `weighhub-uploads` volume in the fleet).
