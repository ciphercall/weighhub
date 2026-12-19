# Laravel 13 / PHP 8.5 upgrade notes

This repository was upgraded from Laravel 10 (`^10.10`, locked 10.48.25) and
PHP 8.2 to Laravel 13 and PHP 8.5.

## Dependency matrix

| Package | Before | After |
| --- | --- | --- |
| `php` | `^8.2` | `^8.5` |
| `laravel/framework` | `^10.10` | `^13.0` (13.48.x) |
| `tymon/jwt-auth` | `^2.1` | `^2.3` |
| `barryvdh/laravel-dompdf` | `^3.1` | `^3.1.2` |
| `intervention/image` | `^2.7` | `^4.0` |
| `intervention/image-laravel` | - | `^4.1` |
| `laravel/sanctum` | `^3.3` | `^4.5` |
| `laravel/tinker` | `^2.8` | `^3.0` |
| `guzzlehttp/guzzle` | `^7.2` | `^7.8.2` |
| `mike42/escpos-php` | `^2.2` | removed (unused) |
| `phpunit/phpunit` | `^10.1` | `^12.0` |
| `nunomaduro/collision` | `^7.0` | `^8.9` |
| `spatie/laravel-ignition` | `^2.0` | `^2.13` |
| `laravel/breeze` | `^1.29` | `^2.4` |
| `laravel/pint` | `^1.0` | `^1.33` |
| `laravel/sail` | `^1.18` | `^1.72` |
| `vite` | `^5.0` | `^8.4` |
| `laravel-vite-plugin` | `^1.0` | `^3.2` |
| `axios` | `^1.6` | `^1.22` |

## Application changes

- Laravel 13 renames the CSRF middleware to `PreventRequestForgery`. The old
  `App\Http\Middleware\VerifyCsrfToken` was replaced and referenced from
  `app/Http/Kernel.php` and `config/sanctum.php`.
- Intervention Image 4 uses `Image::decode()` and
  `encodeUsingFormat(Format::WEBP, quality: 80)`. `UploadAble` and
  `ImageStorageService` were migrated; the old v2 service provider and alias in
  `config/app.php` were removed.
- Image driver configuration moved to `config/intervention-image.php`; camera
  ingest options (`convert_to_webp`, `max_bytes`) remain in `config/image.php`.
- PHP 8.5 deprecates the `PDO::MYSQL_ATTR_SSL_CA` constant; the MySQL options
  in `config/database.php` now use `Pdo\Mysql::ATTR_SSL_CA`.
- The `detection` column migration is guarded with `Schema::hasColumn()` so
  fresh SQLite/MySQL/PostgreSQL databases do not fail on duplicate columns.
- The sector-sharding model resolver and HRM sector-sync command/config were
  removed; the application uses the base tables and sector filtering through
  `user_manages_sectors`.
- Mobile API v1 controllers, request/resource classes, `MobileJwtMiddleware`
  and `ApiErrorResponse` are added under `app/Http` and documented in
  `docs/mobile-api-v1.md`.

## Verification performed

- `composer validate --strict`, `composer audit` clean on PHP 8.5.
- `php artisan about` reports Laravel 13.x / PHP 8.5.x; `route:list` loads all
  741 routes.
- `migrate:fresh --seed` passes on PostgreSQL 16 and MySQL 8.4.
- `npm run build` passes with Vite 8.
- HTTP smoke: `/login` 200, `/` redirects to login, unsigned web POST 419,
  `/api/v1/*` returns structured 401/422 JSON.
- The pre-existing test drift (stale `/api/v1/images/upload` expectations,
  missing `WeightTransactionFactory`, `ExampleTest` expecting 200 on `/`)
  remains unchanged by this upgrade.
