#!/usr/bin/env bash
source "$(dirname "$(readlink -f "$0")")/chung.sh"

bat_phien_ban() {
  local nhan="$1" phien_ban="${1#v}"
  git -C "$MA_NGUON" checkout --quiet --force "$nhan"
  export APP_VERSION="$phien_ban"
  if ! docker image inspect "volta-app:$phien_ban" "volta-web:$phien_ban" >/dev/null 2>&1 || [ "${BUILD_LAI:-0}" = 1 ]; then
    ghi "Build image phiên bản $phien_ban"
    compose build --quiet app web
  fi
  compose up -d --wait db
  if [ "${2:-}" = nang-cap ]; then
    compose run --rm --no-deps -T -e DB_ROOT_PASSWORD="$(doc_env DB_ROOT_PASSWORD)" app php bin/migrate.php </dev/null
  fi
  compose up -d --no-build app web
  sed -i "s/^APP_VERSION=.*/APP_VERSION=$phien_ban/" "$TEP_ENV"
  cho_san_sang "$phien_ban"
}

main() {
  local nhan="${1:-}" cu
  if ! [[ "$nhan" =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
    echo "Cách dùng: trien-khai.sh v1.1.0" >&2
    exit 2
  fi
  mkdir -p "$VAR_DIR" "$SAO_LUU_DIR"
  chmod 700 "$SAO_LUU_DIR"
  exec 9>"$VAR_DIR/trien-khai.lock"
  flock -n 9 || { echo "Đang có một lần triển khai khác chạy." >&2; exit 1; }
  touch "$VAR_DIR/bao-tri"
  trap 'rm -f "$VAR_DIR/bao-tri"' EXIT

  git -C "$MA_NGUON" fetch --quiet --tags origin
  git -C "$MA_NGUON" rev-parse --verify --quiet "refs/tags/$nhan" >/dev/null || { echo "Không có tag $nhan trên kho mã nguồn." >&2; exit 1; }
  cu=""
  if compose ps --status running --services 2>/dev/null | grep -qx app; then
    cu="v$(doc_env APP_VERSION)"
    ghi "Sao lưu trước khi triển khai"
    bash "$MA_NGUON/scripts/sao-luu.sh" "truoc-$nhan"
  fi
  ghi "Triển khai $nhan (đang chạy: ${cu:-chưa có})"
  if bat_phien_ban "$nhan" nang-cap; then
    printf '%s trien-khai %s %s\n' "$(date '+%F %T')" "${cu:-chua-co}" "$nhan" >> "$LICH_SU"
    ghi "Thành công: $(suc_khoe)"
    return
  fi
  ghi "Phiên bản $nhan không đạt kiểm tra sức khỏe"
  compose logs --tail 30 app web || true
  if [ -n "$cu" ]; then
    ghi "Tự quay về $cu"
    bat_phien_ban "$cu" && printf '%s tu-quay-ve %s %s\n' "$(date '+%F %T')" "$nhan" "$cu" >> "$LICH_SU"
  fi
  exit 1
}

if [ "${BASH_SOURCE[0]}" = "$0" ]; then
  main "$@"
  exit
fi
