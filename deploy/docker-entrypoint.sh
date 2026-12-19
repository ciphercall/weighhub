#!/bin/sh
# =============================================================================
#  WeighHub — application image entrypoint
#
#  Used by the `app` service (php-fpm -F). It:
#    1. validates APP_KEY (the fleet renders base64:<32 bytes>; a 64-char hex
#       or passphrase is converted into a stable base64 key),
#    2. validates JWT_SECRET (tymon/jwt-auth signs every web/API token with it),
#    3. waits for the shared fleet-postgres (non-fatal after N attempts),
#    4. recreates the Laravel storage layout and clears stale caches,
#    5. execs the container command.
#
#  It never runs migrations or seeds: the fleet owns those steps
#  (php artisan migrate --force / db:seed --force) through `compose exec`.
#  `docker compose exec` bypasses this entrypoint entirely.
# =============================================================================
set -eu

log() { printf 'weighhub-entrypoint: %s\n' "$*" >&2; }

# -----------------------------------------------------------------------------
#  APP_KEY
#
#  Laravel needs exactly 32 bytes, either raw or as "base64:" + 32 bytes. The
#  fleet provisioner renders APP_KEY as base64 of 32 random bytes, which is
#  accepted untouched. A manually filled .env often holds a 64-char hex or an
#  arbitrary passphrase, which Laravel rejects with "Unsupported cipher or
#  incorrect key length" (every page then 500s inside EncryptCookies). Derive a
#  stable, valid key from whatever was injected; the derivation is
#  deterministic so sessions/cookies survive container recreation.
# -----------------------------------------------------------------------------
normalize_app_key() {
  php -r '
$key = getenv("APP_KEY");
if ($key === false || $key === "") {
    fwrite(STDERR, "APP_KEY is empty\n");
    exit(1);
}
if (strncmp($key, "base64:", 7) === 0) {
    $raw = base64_decode(substr($key, 7), true);
    if ($raw !== false && strlen($raw) === 32) {
        echo $key;
        exit(0);
    }
} elseif (strlen($key) === 32) {
    echo $key;
    exit(0);
}
echo "base64:" . base64_encode(hash("sha256", $key, true));
'
}

if [ -z "${APP_KEY:-}" ]; then
  log "APP_KEY is required (deploy/.env or the fleet-injected value)"
  exit 1
fi

if ! normalized_key="$(normalize_app_key)"; then
  log "APP_KEY could not be normalised - refusing to start"
  exit 1
fi
if [ "$normalized_key" != "$APP_KEY" ]; then
  log "APP_KEY is not a valid Laravel key; derived a stable base64 key from the injected value"
fi
APP_KEY="$normalized_key"
export APP_KEY

# -----------------------------------------------------------------------------
#  JWT_SECRET
#
#  Signs the tokens WebAuthController stores in the session and the mobile API
#  (/api/v1/auth/login). An empty value makes every login fail with
#  "Secret is not set", so refuse to start instead of serving a broken login.
#  The fleet renders it as 64 hex chars (32 random bytes), which satisfies the
#  HS256 minimum key length.
# -----------------------------------------------------------------------------
if [ -z "${JWT_SECRET:-}" ]; then
  log "JWT_SECRET is required (deploy/.env or the fleet-injected value)"
  exit 1
fi

# -----------------------------------------------------------------------------
#  Storage layout
#
#  storage/app/public and storage/logs are shared named volumes, so an empty
#  volume can hide the directories the image created. Recreate them (best
#  effort: the volumes are owned by www-data, which is who we run as).
# -----------------------------------------------------------------------------
ensure_storage() {
  mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache 2>/dev/null || true
}

# -----------------------------------------------------------------------------
#  Database probe (plain PDO, no framework bootstrap needed)
# -----------------------------------------------------------------------------
db_ready() {
  php -r '
$driver = getenv("DB_CONNECTION") ?: "pgsql";
$host   = getenv("DB_HOST") ?: "fleet-postgres";
$port   = getenv("DB_PORT") ?: "5432";
$name   = getenv("DB_DATABASE") ?: "";
$dsn    = $driver === "pgsql"
    ? "pgsql:host={$host};port={$port};dbname={$name};connect_timeout=3"
    : "mysql:host={$host};port={$port};dbname={$name}";
try {
    new PDO($dsn, (string) getenv("DB_USERNAME"), (string) getenv("DB_PASSWORD"), [PDO::ATTR_TIMEOUT => 3]);
    exit(0);
} catch (Throwable $e) {
    exit(1);
}
' 2>/dev/null
}

# wait_for <probe> <max-attempts> <label>
wait_for() {
  fn="$1"
  attempts="$2"
  label="$3"
  n=0
  while [ "$n" -lt "$attempts" ]; do
    if "$fn"; then
      if [ "$n" -gt 0 ]; then
        log "$label is ready (after $((n * 2))s)"
      fi
      return 0
    fi
    n=$((n + 1))
    if [ "$n" -eq 1 ] || [ $((n % 10)) -eq 0 ]; then
      log "waiting for $label (${n}/${attempts})"
    fi
    sleep 2
  done
  return 1
}

# -----------------------------------------------------------------------------
#  Laravel housekeeping
#
#  Deliberately NO `config:cache` / `route:cache`:
#    * routes/web.php registers closures (`/`), which `route:cache` refuses;
#    * the fleet renders deploy/.env on every deploy and the containers are
#      recreated — a cached config would hide a rotated DB password.
#  Only stale caches are cleared so an image or volume never reuses them.
# -----------------------------------------------------------------------------
prepare_application() {
  ensure_storage

  # bootstrap/cache/packages.php is not baked into the image (the build context
  # excludes bootstrap/cache); regenerate it so the first request is not slower.
  php artisan package:discover --no-interaction >/dev/null 2>&1 \
    || log "package:discover failed - continuing"

  # public/storage -> storage/app/public (idempotent, best effort; already
  # baked into the image, this covers a mounted volume that hides the target).
  php artisan storage:link --no-interaction >/dev/null 2>&1 || true

  php artisan config:clear --no-interaction >/dev/null 2>&1 || true
  php artisan route:clear --no-interaction >/dev/null 2>&1 || true
  php artisan view:clear --no-interaction >/dev/null 2>&1 || true
}

# -----------------------------------------------------------------------------
#  Role dispatch
# -----------------------------------------------------------------------------
case "${1:-}" in
  php-fpm*) role="fpm" ;;
  php)      role="cli" ;;
  *)        role="exec" ;;
esac

if [ "$role" != "exec" ]; then
  if ! wait_for db_ready 45 "database ${DB_HOST:-fleet-postgres}:${DB_PORT:-5432}/${DB_DATABASE:-?}"; then
    # Do not crash: keep the container up so logs, /api/health and the fleet UI
    # stay observable. Login and migrations fail until the DB is reachable.
    log "database is not reachable yet - starting anyway"
  fi
fi

if [ "$role" = "fpm" ]; then
  prepare_application
fi

if [ "$role" = "cli" ]; then
  ensure_storage
  php artisan package:discover --no-interaction >/dev/null 2>&1 || true
fi

if [ "$role" != "exec" ] && [ -n "${WEIGHHUB_PRINT_RUNTIME:-}" ]; then
  log "APP_ENV=${APP_ENV:-} APP_DEBUG=${APP_DEBUG:-} DB_HOST=${DB_HOST:-} DB_DATABASE=${DB_DATABASE:-} image=$(cat .weighhub-image-sha 2>/dev/null || echo unknown)"
fi

exec "$@"
