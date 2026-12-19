# WeighHub — fleet deployment

Fleet slug: `weighhub` · hostname: `https://weighhub.ciphercall.dev` · upstream port: `8107` · database: shared `fleet-postgres` (DB/role `weighhub`).

## Topology

| Service | Image | Role |
|---|---|---|
| `app` | `weighhub/app:${FLEET_IMAGE_TAG}` | php-fpm 8.5 (Laravel 13), `deploy/Dockerfile` target `app` |
| `web` | `weighhub/web:${FLEET_IMAGE_TAG}` | nginx 1.27, serves `public/`, fastcgi to `app:9000`, publishes `127.0.0.1:${WEB_PORT:-8107}:80` |

Both join the external `fleet-net` network. No database container: the gatekeeper creates the shared database/role and injects `DB_*` into `deploy/.env` (rendered from `deploy/.env.example`). `APP_KEY` and `JWT_SECRET` are generated per project by the fleet.

## Data and seeding

- Migrations: `php artisan migrate --force` (registry `database.migrate`).
- Seed: `php artisan db:seed --force` (registry `database.seed`, `seedMode: if-empty`). Seeds geo reference data plus `DemoDataSeeder` (demo admin, sector, dealer, 8 sample weight transactions).
- Demo login: `admin@demo.local` / `Demo@12345` (documented demo account).

## Health

- `GET /api/health` → `200 {"ok":true}` (dependency-free liveness route).
- Ready probe: `/` (302 → `/login` when unauthenticated).

## Environment

All variables live in `deploy/.env.example`. Outbound integrations (`HRM_API_BASE_URL`, `SMS_GATEWAY_URL`, `HATCHERY_API_BASE_URL`) are blank by default and their code paths no-op when unset. `APP_ENV=production`, `APP_DEBUG=false`, `MAIL_MAILER=log`, `QUEUE_CONNECTION=sync`.

## Proxy headers

The gatekeeper proxies with `Host: 127.0.0.1:<port>` and `X-Forwarded-Host`/`X-Forwarded-Proto`. `deploy/nginx.conf` rebuilds `Host`/HTTPS for PHP and `App\Http\Middleware\TrustProxies` trusts proxies (`*`), so redirects and asset URLs use the public hostname.

## Volumes

- `weighhub-uploads` → `storage/app/public` (camera photos, served via `public/storage` link)
- `weighhub-logs` → `storage/logs`
