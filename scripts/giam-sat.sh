#!/usr/bin/env bash
source "$(dirname "$(readlink -f "$0")")/chung.sh"

canh_bao() {
  local dong
  dong="$(ghi "$*")"
  echo "$dong" | tee -a "$VAR_DIR/canh-bao.log"
  local webhook
  webhook="$(doc_env ALERT_WEBHOOK)"
  if [ -n "$webhook" ]; then
    curl -fsS -m 5 -H 'Content-Type: application/json' -d "{\"text\":\"[Volta] $*\"}" "$webhook" >/dev/null || true
  fi
}

trang_thai() {
  local ma
  ma="$(compose ps -aq "$1" 2>/dev/null | head -n 1)"
  [ -n "$ma" ] || { echo khong-co; return; }
  docker inspect -f '{{if ne .State.Status "running"}}{{.State.Status}}{{else if .State.Health}}{{.State.Health.Status}}{{else}}running{{end}}' "$ma"
}

do_cpu() {
  local a b
  a=($(head -n 1 /proc/stat)); sleep 1; b=($(head -n 1 /proc/stat))
  awk -v a="${a[*]:1:8}" -v b="${b[*]:1:8}" 'BEGIN {split(a,x," "); split(b,y," "); for (i=1;i<=8;i++) t+=y[i]-x[i]; n=(y[4]+y[5])-(x[4]+x[5]); printf "%.1f", t ? 100*(t-n)/t : 0}'
}

main() {
  local cpu ram disk web app db http truoc hien dv so ten so_sp sp_truoc
  mkdir -p "$VAR_DIR"
  cpu="$(do_cpu)"
  ram="$(free | awk '/^Mem:/ {printf "%.1f", 100*($2-$7)/$2}')"
  disk="$(df -P "$VOLTA_HOME" | awk 'NR==2 {gsub("%",""); print $5}')"
  web="$(trang_thai web)"; app="$(trang_thai app)"; db="$(trang_thai db)"
  http="$(curl -s -o /dev/null -m 8 -w '%{http_code}' "$(dia_chi_noi_bo)/health" || true)"
  [ -s "$VAR_DIR/giam-sat.csv" ] || echo 'thoi_gian,cpu,ram,disk,web,app,db,http' > "$VAR_DIR/giam-sat.csv"
  echo "$(date '+%F %T'),$cpu,$ram,$disk,$web,$app,$db,$http" >> "$VAR_DIR/giam-sat.csv"
  printf '{"epoch":%s,"cpu":%s,"ram":%s,"disk":%s,"web":"%s","app":"%s","db":"%s","http":"%s"}\n' "$(date +%s)" "$cpu" "$ram" "$disk" "$web" "$app" "$db" "$http" > "$VAR_DIR/giam-sat.json.tam"
  mv "$VAR_DIR/giam-sat.json.tam" "$VAR_DIR/giam-sat.json"

  if [ "$(wc -l < "$VAR_DIR/giam-sat.csv")" -gt 44000 ]; then
    { head -n 1 "$VAR_DIR/giam-sat.csv"; tail -n 43200 "$VAR_DIR/giam-sat.csv"; } > "$VAR_DIR/giam-sat.csv.tam"
    mv "$VAR_DIR/giam-sat.csv.tam" "$VAR_DIR/giam-sat.csv"
  fi
  if [ "$(date +%H%M)" = 0300 ]; then
    compose exec -T app find /var/www/storage/logs -name '*.log' -mtime +14 -delete || true
  fi
  [ ! -e "$VAR_DIR/bao-tri" ] || return 0

  for so in "CPU $cpu" "RAM $ram" "DISK $disk"; do
    ten="${so% *}"
    awk -v v="${so#* }" 'BEGIN {exit !(v > 90)}' && canh_bao "CẢNH BÁO: $ten đang ở mức ${so#* }%"
  done
  hien=tot
  for dv in "web $web" "app $app" "db $db"; do
    case "${dv#* }" in
      exited|dead|created|khong-co|paused)
        hien=loi
        canh_bao "SỰ CỐ: dịch vụ ${dv% *} ở trạng thái ${dv#* }, đang tự khởi động lại"
        compose up -d --no-build "${dv% *}" >/dev/null 2>&1 || canh_bao "SỰ CỐ: chưa khởi động lại được ${dv% *}"
        ;;
      unhealthy)
        hien=loi
        canh_bao "SỰ CỐ: dịch vụ ${dv% *} không phản hồi kiểm tra sức khỏe"
        ;;
    esac
  done
  if [ "$http" != 200 ]; then
    hien=loi
    canh_bao "SỰ CỐ: /health trả về mã $http"
  fi
  so_sp="$(mysql_root mysql -uroot -N -B -e "SELECT COUNT(*) FROM \`$(doc_env DB_NAME)\`.products" 2>/dev/null || true)"
  if [[ "$so_sp" =~ ^[0-9]+$ ]]; then
    sp_truoc="$(cat "$VAR_DIR/so-san-pham" 2>/dev/null || echo 0)"
    if [ "$sp_truoc" -ge 10 ] && [ $((so_sp * 100)) -lt $((sp_truoc * 80)) ]; then
      canh_bao "SỰ CỐ: số sản phẩm giảm đột ngột từ $sp_truoc xuống $so_sp, có thể bị xóa nhầm"
    fi
    echo "$so_sp" > "$VAR_DIR/so-san-pham"
  fi
  truoc="$(cat "$VAR_DIR/trang-thai" 2>/dev/null || echo tot)"
  if [ "$truoc" = loi ] && [ "$hien" = tot ]; then
    canh_bao "KHÔI PHỤC: mọi dịch vụ hoạt động bình thường"
  fi
  echo "$hien" > "$VAR_DIR/trang-thai"
}

main "$@"
exit
