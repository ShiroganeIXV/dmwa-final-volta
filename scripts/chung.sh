#!/usr/bin/env bash
set -euo pipefail

VOLTA_HOME="${VOLTA_HOME:-/opt/volta}"
MA_NGUON="$VOLTA_HOME/ma-nguon"
TEP_ENV="$VOLTA_HOME/.env"
VAR_DIR="$VOLTA_HOME/var"
SAO_LUU_DIR="$VOLTA_HOME/backups"
LICH_SU="$VAR_DIR/lich-su-trien-khai.log"
export VAR_DIR TZ=Asia/Ho_Chi_Minh

doc_env() {
  sed -n "s/^$1=//p" "$TEP_ENV" | tail -n 1
}

COMPOSE_PROJECT_NAME="$(doc_env COMPOSE_PROJECT_NAME)"
export COMPOSE_PROJECT_NAME="${COMPOSE_PROJECT_NAME:-volta}"

compose() {
  docker compose --project-directory "$MA_NGUON" -f "$MA_NGUON/docker-compose.yml" --env-file "$TEP_ENV" "$@"
}

mysql_root() {
  compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec "$@"' sh "$@"
}

ghi() {
  printf '%s %s\n' "$(date '+%F %T')" "$*"
}

dia_chi_noi_bo() {
  printf 'http://%s' "$(doc_env HTTP_BIND)"
}

suc_khoe() {
  curl -fsS -m 5 "$(dia_chi_noi_bo)/health" 2>/dev/null
}

cho_san_sang() {
  local phien_ban="$1" lan
  for lan in $(seq 1 30); do
    if suc_khoe | grep -q "\"status\":\"ok\".*\"version\":\"$phien_ban\""; then
      return 0
    fi
    sleep 2
  done
  return 1
}
