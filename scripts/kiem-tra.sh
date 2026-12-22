#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$(readlink -f "$0")")/.."
NHAN="${1:-HEAD}"
CONG="${CONG:-8098}"
THU_MUC="$(mktemp -d)"
export COMPOSE_PROJECT_NAME=volta-ci HTTP_BIND="127.0.0.1:$CONG" VAR_DIR="$THU_MUC/var"

don_dep() {
  (cd "$THU_MUC/ma" 2>/dev/null && docker compose down -v --remove-orphans >/dev/null 2>&1) || true
  rm -rf "$THU_MUC"
}
trap don_dep EXIT

mkdir -p "$THU_MUC/ma" "$VAR_DIR"
git archive "$NHAN" | tar -x -C "$THU_MUC/ma"
cd "$THU_MUC/ma"
cp .env.example .env
set -a; . ./.env; set +a
export HTTP_BIND="127.0.0.1:$CONG" APP_VERSION="ci-$(date +%s)"

echo "[1/4] Kiểm tra cú pháp shell"
for f in scripts/*.sh tests/tai/*.sh database/init/*.sh; do bash -n "$f"; done
echo "[2/4] Build image và khởi động cụm sạch"
docker compose up -d --build --wait >/dev/null 2>&1 || { docker compose logs --tail 50; exit 1; }
echo "[3/4] Kiểm tra cú pháp PHP, tạo bảng, nạp dữ liệu"
docker compose exec -T app sh -c 'find /var/www/app -name "*.php" | xargs -n1 -P4 php -l | grep -v "^No syntax"; test $? -eq 1'
docker compose exec -T -e DB_ROOT_PASSWORD app php bin/migrate.php
docker compose exec -T -e SEED_PASSWORD app php bin/seed.php
echo "[4/4] Kiểm thử Playwright tại http://localhost:$CONG"
if [ -n "${LENH_KIEM_THU:-}" ]; then
  BASE_URL="http://localhost:$CONG" bash -c "$LENH_KIEM_THU"
else
  cd tests/e2e
  npm ci --no-audit --no-fund --silent
  npx playwright install --with-deps chromium >/dev/null
  BASE_URL="http://localhost:$CONG" npm test
fi
docker image rm "volta-app:$APP_VERSION" "volta-web:$APP_VERSION" >/dev/null 2>&1 || true
echo "Đạt: $NHAN sẵn sàng để gắn tag và triển khai"
