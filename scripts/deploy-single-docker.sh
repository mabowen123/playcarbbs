#!/usr/bin/env bash
# 单机 Docker（LNMP php84 挂载代码）生产/预发发布脚本
# 用法（在仓库根目录）：
#   ./scripts/deploy-single-docker.sh
#   ./scripts/deploy-single-docker.sh --with-frontend
#   ./scripts/deploy-single-docker.sh --migrate
#   ./scripts/deploy-single-docker.sh --reload-fpm
#   ./scripts/deploy-single-docker.sh --branch main
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

PHP_CONTAINER="${PHP_CONTAINER:-php84}"
APP_PATH_IN_CONTAINER="${APP_PATH_IN_CONTAINER:-/workspace/html/playcarbbs}"
RUN_AS="${RUN_AS:-www-data}"

WITH_FRONTEND=0
DO_MIGRATE=0
RELOAD_FPM=0
BRANCH=""
SKIP_PULL=0

for arg in "$@"; do
  case "$arg" in
    --with-frontend) WITH_FRONTEND=1 ;;
    --migrate) DO_MIGRATE=1 ;;
    --reload-fpm) RELOAD_FPM=1 ;;
    --skip-pull) SKIP_PULL=1 ;;
    --branch=*) BRANCH="${arg#*=}" ;;
    --branch)
      echo "use --branch=NAME" >&2
      exit 2
      ;;
    -h|--help)
      sed -n '1,20p' "$0"
      exit 0
      ;;
    *)
      echo "unknown arg: $arg" >&2
      exit 2
      ;;
  esac
done

exec_php() {
  docker exec -u "$RUN_AS" "$PHP_CONTAINER" bash -lc "cd $APP_PATH_IN_CONTAINER && $*"
}

echo "==> container: $PHP_CONTAINER"
docker ps --filter "name=^/${PHP_CONTAINER}$" --format '{{.Names}} {{.Status}}' | grep -q "$PHP_CONTAINER"

if [[ "$SKIP_PULL" -eq 0 ]]; then
  echo "==> git"
  if [[ -n "$BRANCH" ]]; then
    git fetch --prune origin
    git checkout "$BRANCH"
    git pull --ff-only origin "$BRANCH"
  else
    git pull --ff-only
  fi
  git rev-parse --short HEAD
else
  echo "==> skip git pull"
fi

if [[ -f composer.json ]]; then
  # 有 lock 变更时再装；强制完整安装可设 FORCE_COMPOSER=1
  if [[ "${FORCE_COMPOSER:-0}" == "1" ]] || git diff --name-only HEAD@{1} HEAD 2>/dev/null | grep -qE 'composer\.(json|lock)'; then
    echo "==> composer install"
    exec_php "composer install --no-dev --optimize-autoloader --no-interaction"
  else
    echo "==> composer skipped (no composer file change in last pull range; FORCE_COMPOSER=1 to force)"
  fi
fi

if [[ "$DO_MIGRATE" -eq 1 ]]; then
  echo "==> migrate"
  exec_php "php artisan migrate --force"
fi

echo "==> laravel caches (production-safe)"
# 本地 APP_ENV=local 也可执行；生产务必 .env 正确后再 cache
exec_php "php artisan optimize:clear" || true
if exec_php "php -r 'echo getenv(\"APP_ENV\") ?: \"\";'" 2>/dev/null | grep -qi '^production$'; then
  exec_php "php artisan config:cache"
  exec_php "php artisan route:cache"
  exec_php "php artisan view:cache"
else
  echo "    APP_ENV not production inside container — skip config/route/view cache (use optimize:clear only)"
fi

if [[ "$WITH_FRONTEND" -eq 1 ]]; then
  echo "==> frontend build"
  if [[ -d frontend ]]; then
    (cd frontend && npm ci && npm run build)
  else
    echo "frontend/ missing" >&2
    exit 1
  fi
fi

if [[ "$RELOAD_FPM" -eq 1 ]]; then
  echo "==> php-fpm graceful reload"
  docker exec -u root "$PHP_CONTAINER" bash -lc 'php-fpm -t && kill -USR2 1'
fi

echo "==> smoke"
exec_php "php artisan about" | head -20 || true
exec_php "php artisan schedule:list" || true

echo "OK deploy $(date '+%Y-%m-%d %H:%M:%S')"
