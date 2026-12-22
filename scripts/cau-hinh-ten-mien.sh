#!/usr/bin/env bash
source "$(dirname "$(readlink -f "$0")")/chung.sh"

main() {
  local ten_mien="${1:-}" mau tep
  if ! [[ "$ten_mien" =~ ^[a-z0-9.-]+\.[a-z]{2,}$ ]]; then
    echo "Cách dùng: cau-hinh-ten-mien.sh ten-mien-cua-ban" >&2
    exit 2
  fi
  mau="$MA_NGUON/ops/nginx/volta.conf"
  tep="/etc/nginx/sites-available/volta-$ten_mien.conf"
  mkdir -p /var/www/html
  ap_dung() {
    ln -sfn "$tep" "/etc/nginx/sites-enabled/$(basename "$tep")"
    if ! nginx -t 2>/dev/null; then
      nginx -t || true
      rm -f "/etc/nginx/sites-enabled/$(basename "$tep")"
      echo "Cấu hình nginx lỗi, đã gỡ site mới." >&2
      exit 1
    fi
    systemctl reload nginx
  }
  if [ ! -d "/etc/letsencrypt/live/$ten_mien" ]; then
    sed -n '1,/^}/p' "$mau" | sed "s/TEN_MIEN/$ten_mien/g" > "$tep"
    ap_dung
    certbot certonly --webroot -w /var/www/html -d "$ten_mien" --non-interactive --agree-tos --register-unsafely-without-email --deploy-hook "systemctl reload nginx" </dev/null
  fi
  sed -e "s/TEN_MIEN/$ten_mien/g" -e "s#http://127.0.0.1:8096#$(dia_chi_noi_bo)#" "$mau" > "$tep"
  ap_dung
  sed -i "s#^APP_URL=.*#APP_URL=https://$ten_mien#" "$TEP_ENV"
  ghi "Website: https://$ten_mien (mã $(curl -s -o /dev/null -m 10 -w '%{http_code}' "https://$ten_mien/"))"
}

main "$@"
exit
