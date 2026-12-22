FROM nginx:1.28-alpine
COPY docker/web/nginx.conf /etc/nginx/nginx.conf
COPY docker/web/bao-mat.inc docker/web/php.inc docker/web/toi-uu.conf docker/web/tinh.inc /etc/nginx/
COPY docker/web/bao-tri.html /usr/share/nginx/html/bao-tri.html
COPY app/public/ /var/www/app/public/
HEALTHCHECK --interval=15s --timeout=4s --retries=3 --start-period=5s CMD wget -q -O /dev/null http://127.0.0.1/ping || exit 1
