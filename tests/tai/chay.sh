#!/usr/bin/env bash
set -euo pipefail
GOC_DU_AN="$(readlink -f "$(dirname "$0")/../..")"
cd "$GOC_DU_AN"
export COMPOSE_PROJECT_NAME=volta-tai APP_ENV=production APP_URL=http://localhost HTTP_BIND=127.0.0.1:8099 APP_VERSION="${APP_VERSION:-1.0.0}"
export DB_HOST=db DB_PORT=3306 DB_NAME=volta DB_USER=volta_app DB_PASSWORD=kiem-thu-tai DB_ROOT_PASSWORD=kiem-thu-tai-goc CACHE_TTL=60 VAR_DIR=/tmp/volta-tai-var
export CACHE_ENABLED=0 SEARCH_MODE=like
KET_QUA="${KET_QUA:-/tmp/volta-ket-qua-tai}"
mkdir -p "$VAR_DIR" "$KET_QUA"
TRUOC=(docker compose --env-file /dev/null -f docker-compose.yml -f docker-compose.truoc-toi-uu.yml)
SAU=(docker compose --env-file /dev/null -f docker-compose.yml)

giai_thich() {
  docker exec -i volta-tai-db-1 mysql -uroot -p"$DB_ROOT_PASSWORD" --default-character-set=utf8mb4 volta -e "
    EXPLAIN ANALYZE SELECT p.id FROM products p WHERE p.status='active' AND p.category_id=6 ORDER BY p.price, p.id LIMIT 12\G
    EXPLAIN ANALYZE SELECT p.id FROM products p WHERE p.status='active' ORDER BY p.updated_at DESC, p.id DESC LIMIT 12\G
    EXPLAIN ANALYZE SELECT p.id FROM products p WHERE p.status='active' AND $1 ORDER BY p.updated_at DESC, p.id DESC LIMIT 12\G" 2>/dev/null > "$KET_QUA/explain-$2.txt"
}

do_tai() {
  local giai_doan="$1" vus pid
  docker run --rm --network volta-tai_bien -v "$GOC_DU_AN/tests/tai:/k:ro" -e VUS=5 -e THOI_LUONG=8s grafana/k6 run --quiet /k/kich-ban.js >/dev/null
  for vus in 10 50 100; do
    ( while true; do docker stats --no-stream --format '{{.Name}};{{.CPUPerc}};{{.MemUsage}}' volta-tai-app-1 volta-tai-db-1 volta-tai-web-1; done > "$KET_QUA/$giai_doan-$vus.stats" ) &
    pid=$!
    docker run --rm --network volta-tai_bien -v "$GOC_DU_AN/tests/tai:/k:ro" -e VUS="$vus" -e THOI_LUONG=60s grafana/k6 run --quiet /k/kich-ban.js > "$KET_QUA/$giai_doan-$vus.json"
    kill "$pid" 2>/dev/null; wait "$pid" 2>/dev/null || true
    echo "$giai_doan $(cat "$KET_QUA/$giai_doan-$vus.json")"
  done
}

"${SAU[@]}" down -v --remove-orphans >/dev/null 2>&1 || true
"${TRUOC[@]}" up -d --build --wait >/dev/null 2>&1
"${TRUOC[@]}" exec -T -e DB_ROOT_PASSWORD="$DB_ROOT_PASSWORD" app php bin/migrate.php 001
"${TRUOC[@]}" exec -T -e SEED_PASSWORD=KiemThuTai2026 app php bin/seed.php
"${TRUOC[@]}" exec -T app php -- 20000 < tests/tai/sinh-du-lieu-lon.php
docker exec volta-tai-db-1 mysql -uroot -p"$DB_ROOT_PASSWORD" volta -e 'ANALYZE TABLE products, product_images' >/dev/null 2>&1
giai_thich "p.name LIKE '%iphone 15%'" truoc
do_tai truoc

export CACHE_ENABLED=1 SEARCH_MODE=fulltext
"${SAU[@]}" up -d --wait >/dev/null 2>&1
"${SAU[@]}" exec -T -e DB_ROOT_PASSWORD="$DB_ROOT_PASSWORD" app php bin/migrate.php
docker exec volta-tai-db-1 mysql -uroot -p"$DB_ROOT_PASSWORD" volta -e 'ANALYZE TABLE products, product_images' >/dev/null 2>&1
giai_thich "MATCH(p.name) AGAINST ('+iphone* +15*' IN BOOLEAN MODE)" sau
do_tai sau
"${SAU[@]}" down -v >/dev/null 2>&1
echo "Kết quả: $KET_QUA"
