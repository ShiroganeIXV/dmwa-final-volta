#!/usr/bin/env bash
source "$(dirname "$(readlink -f "$0")")/chung.sh"

sql() {
  mysql_root mysql -uroot --default-character-set=utf8mb4 -N -B -e "$1"
}

phuc_hoi_toan_bo() {
  local ban="$1" csdl="$2"
  bash "$MA_NGUON/scripts/sao-luu.sh" truoc-phuc-hoi
  touch "$VAR_DIR/bao-tri"
  trap 'rm -f "$VAR_DIR/bao-tri"' EXIT
  compose stop app
  sql "DROP DATABASE \`$csdl\`; CREATE DATABASE \`$csdl\` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci"
  zcat "$ban/csdl.sql.gz" | mysql_root mysql -uroot --default-character-set=utf8mb4 "$csdl"
  compose start app
}

phuc_hoi_san_pham() {
  local ban="$1" csdl="$2" tam="${2}_phuc_hoi" bang cot
  sql "DROP DATABASE IF EXISTS \`$tam\`; CREATE DATABASE \`$tam\` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci"
  zcat "$ban/csdl.sql.gz" | mysql_root mysql -uroot --default-character-set=utf8mb4 "$tam"
  for bang in categories products product_images; do
    cot="$(sql "SET SESSION group_concat_max_len=10000; SELECT GROUP_CONCAT(CONCAT('\`', a.column_name, '\`') ORDER BY a.ordinal_position) FROM information_schema.columns a JOIN information_schema.columns b ON b.table_schema='$tam' AND b.table_name=a.table_name AND b.column_name=a.column_name WHERE a.table_schema='$csdl' AND a.table_name='$bang' AND a.generation_expression=''")"
    sql "INSERT IGNORE INTO \`$csdl\`.\`$bang\` ($cot) SELECT $cot FROM \`$tam\`.\`$bang\`"
  done
  sql "DROP DATABASE \`$tam\`"
}

main() {
  local ban="${1:-}" che_do="${2:-toan-bo}" csdl
  if [ -z "$ban" ] || ! [[ "$che_do" =~ ^(toan-bo|san-pham)$ ]]; then
    echo "Cách dùng: phuc-hoi.sh <thư mục sao lưu | moi-nhat> [toan-bo|san-pham]" >&2
    exit 2
  fi
  if [ "$ban" = moi-nhat ]; then
    ban="$(find "$SAO_LUU_DIR" -mindepth 1 -maxdepth 1 -type d -name '20*' | sort | tail -n 1)"
  fi
  (cd "$ban" && sha256sum --check --quiet SHA256SUMS)
  csdl="$(doc_env DB_NAME)"
  ghi "Phục hồi ($che_do) từ $ban, đang có $(sql "SELECT COUNT(*) FROM \`$csdl\`.products") sản phẩm"
  if [ "$che_do" = san-pham ]; then
    phuc_hoi_san_pham "$ban" "$csdl"
  else
    phuc_hoi_toan_bo "$ban" "$csdl"
  fi
  docker run --rm -i -v "${COMPOSE_PROJECT_NAME}_storage:/kho" --entrypoint tar "volta-web:$(doc_env APP_VERSION)" -C /kho -xzf - < "$ban/anh.tar.gz"
  compose exec -T app sh -c 'rm -f /var/www/storage/cache/*'
  cho_san_sang "$(doc_env APP_VERSION)"
  ghi "Hoàn tất, hiện có $(sql "SELECT COUNT(*) FROM \`$csdl\`.products") sản phẩm: $(suc_khoe)"
}

main "$@"
exit
