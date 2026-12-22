#!/usr/bin/env bash
set -euo pipefail

VOLTA_HOME="${VOLTA_HOME:-/opt/volta}"
KHO_GIT="${1:-}"
TEN="$(basename "$VOLTA_HOME")"

main() {
  [ "$(id -u)" = 0 ] || { echo "Hãy chạy bằng quyền root." >&2; exit 1; }
  command -v docker >/dev/null || { echo "Máy chưa có Docker." >&2; exit 1; }
  mkdir -p "$VOLTA_HOME/var" "$VOLTA_HOME/backups"
  chmod 700 "$VOLTA_HOME/backups"
  if [ ! -d "$VOLTA_HOME/ma-nguon/.git" ]; then
    [ -n "$KHO_GIT" ] || { echo "Cách dùng: cai-dat.sh <địa chỉ kho git>" >&2; exit 2; }
    git clone --quiet "$KHO_GIT" "$VOLTA_HOME/ma-nguon"
  fi
  if [ ! -f "$VOLTA_HOME/.env" ]; then
    umask 077
    sed -e "s/^DB_PASSWORD=.*/DB_PASSWORD=$(openssl rand -hex 20)/" \
        -e "s/^DB_ROOT_PASSWORD=.*/DB_ROOT_PASSWORD=$(openssl rand -hex 24)/" \
        -e "s/^SEED_PASSWORD=.*/SEED_PASSWORD=Volta-$(openssl rand -hex 5)/" \
        "$VOLTA_HOME/ma-nguon/.env.production.example" > "$VOLTA_HOME/.env"
    echo "COMPOSE_PROJECT_NAME=$TEN" >> "$VOLTA_HOME/.env"
    echo "Đã tạo $VOLTA_HOME/.env với mật khẩu ngẫu nhiên. Hãy sửa APP_URL và HTTP_BIND nếu cần."
  fi
  [ -s "$VOLTA_HOME/var/lich-su-trien-khai.log" ] || touch "$VOLTA_HOME/var/bao-tri"
  for don_vi in "$VOLTA_HOME"/ma-nguon/ops/systemd/*; do
    sed -e "s#@HOME@#$VOLTA_HOME#g" -e "s#@TEN@#$TEN#g" "$don_vi" > "/etc/systemd/system/$TEN-$(basename "$don_vi")"
  done
  systemctl daemon-reload
  systemctl enable --quiet "$TEN-khoi-dong.service"
  systemctl enable --quiet --now "$TEN-giam-sat.timer" "$TEN-sao-luu.timer"
  systemctl list-timers "$TEN-*" --no-pager
}

main
exit
