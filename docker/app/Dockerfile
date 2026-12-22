FROM php:8.3-fpm-alpine
RUN apk add --no-cache libwebp libjpeg-turbo libpng \
 && apk add --no-cache --virtual .build $PHPIZE_DEPS libwebp-dev libjpeg-turbo-dev libpng-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" gd pdo_mysql opcache \
 && apk del .build
COPY docker/app/php.ini /usr/local/etc/php/conf.d/zz-volta.ini
COPY docker/app/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY docker/app/entrypoint.sh /usr/local/bin/volta-entrypoint
RUN rm -f /usr/local/etc/php-fpm.d/zz-docker.conf && chmod 755 /usr/local/bin/volta-entrypoint
WORKDIR /var/www/app
COPY app/ /var/www/app/
COPY database/ /var/www/database/
ARG APP_VERSION=dev
ENV APP_VERSION=$APP_VERSION
ENTRYPOINT ["volta-entrypoint"]
CMD ["php-fpm", "-F"]
HEALTHCHECK --interval=15s --timeout=4s --retries=3 --start-period=10s CMD php -r '$s=@fsockopen("127.0.0.1",9000,$e,$m,2);exit($s?0:1);'
