#!/usr/bin/env bash
source "$(dirname "$(readlink -f "$0")")/trien-khai.sh"

quay_ve() {
  local hien_tai nhan
  hien_tai="v$(doc_env APP_VERSION)"
  nhan="${1:-$(awk -v v="$hien_tai" '$NF == v && $(NF-1) != v && $(NF-1) != "chua-co" {truoc = $(NF-1)} END {print truoc}' "$LICH_SU")}"
  [ -n "$nhan" ] || { echo "Không tìm thấy phiên bản trước. Cách dùng: rollback.sh v1.0.0" >&2; exit 1; }
  git -C "$MA_NGUON" rev-parse --verify --quiet "refs/tags/$nhan" >/dev/null || { echo "Không có tag $nhan." >&2; exit 1; }
  exec 9>"$VAR_DIR/trien-khai.lock"
  flock -n 9 || { echo "Đang có một lần triển khai khác chạy." >&2; exit 1; }
  touch "$VAR_DIR/bao-tri"
  trap 'rm -f "$VAR_DIR/bao-tri"' EXIT
  ghi "Sao lưu trước khi quay về"
  bash "$MA_NGUON/scripts/sao-luu.sh" "truoc-quay-ve-$nhan"
  ghi "Quay về từ $hien_tai xuống $nhan, giữ nguyên cơ sở dữ liệu"
  bat_phien_ban "$nhan" || { ghi "Quay về thất bại"; exit 1; }
  printf '%s quay-ve %s %s\n' "$(date '+%F %T')" "$hien_tai" "$nhan" >> "$LICH_SU"
  ghi "Thành công: $(suc_khoe)"
}

quay_ve "$@"
exit
