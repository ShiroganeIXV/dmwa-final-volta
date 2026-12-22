#!/usr/bin/env bash
source "$(dirname "$(readlink -f "$0")")/chung.sh"

main() {
  local nhan="${1:-hang-ngay}" thu_muc giu
  umask 077
  thu_muc="$SAO_LUU_DIR/$(date +%Y%m%d-%H%M%S)-$nhan"
  mkdir -p "$thu_muc" "$VAR_DIR"
  mysql_root mysqldump -uroot --single-transaction --quick --routines --triggers --set-gtid-purged=OFF --no-tablespaces "$(doc_env DB_NAME)" | gzip > "$thu_muc/csdl.sql.gz"
  gzip -t "$thu_muc/csdl.sql.gz"
  zcat "$thu_muc/csdl.sql.gz" | tail -n 1 | grep -q 'Dump completed' || { ghi "LỖI: bản sao cơ sở dữ liệu không trọn vẹn"; exit 1; }
  docker run --rm -v "${COMPOSE_PROJECT_NAME}_storage:/kho:ro" --entrypoint tar "volta-web:$(doc_env APP_VERSION)" -C /kho -czf - uploads > "$thu_muc/anh.tar.gz"
  git -C "$MA_NGUON" bundle create --quiet "$thu_muc/ma-nguon.bundle" --all
  cp "$TEP_ENV" "$thu_muc/cau-hinh.env"
  (cd "$thu_muc" && sha256sum csdl.sql.gz anh.tar.gz ma-nguon.bundle > SHA256SUMS)
  giu="$(doc_env BACKUP_KEEP_DAYS)"
  find "$SAO_LUU_DIR" -mindepth 1 -maxdepth 1 -type d -name '20*' -mtime "+${giu:-14}" -exec rm -rf {} +
  printf '{"epoch":%s,"size":"%s","name":"%s"}\n' "$(date +%s)" "$(du -sh "$thu_muc" | cut -f1)" "$(basename "$thu_muc")" > "$VAR_DIR/sao-luu.json"
  chmod 644 "$VAR_DIR/sao-luu.json"
  ghi "Đã sao lưu: $thu_muc ($(du -sh "$thu_muc" | cut -f1))"
}

main "$@"
exit
