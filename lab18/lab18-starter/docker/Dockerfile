# app = PHP-FPM ของ Laravel (R2-M05: ขั้น build กับ runtime ใช้ base เดียวกัน ส่วนขยายชุดเดียวกัน)
# ทุก FROM อ้าง release-manifest.env (R3-M09): compose ส่ง IMAGE_* เป็น build arg
ARG IMAGE_PHP
ARG IMAGE_COMPOSER
FROM ${IMAGE_COMPOSER} AS composer_bin
FROM ${IMAGE_PHP} AS base
RUN apk add --no-cache postgresql-libs libpng libjpeg-turbo freetype \
 && apk add --no-cache --virtual .build $PHPIZE_DEPS postgresql-dev libpng-dev libjpeg-turbo-dev freetype-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j2 <<เติม b2ext: ส่วนขยาย PHP 3 ตัวที่ Laravel กับ PostgreSQL และรูปภาพต้องใช้ (pdo_...)>> \
 && apk del .build

FROM base AS vendor
COPY --from=composer_bin /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY src/composer.json src/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY src/ ./
RUN composer install --no-dev --optimize-autoloader --no-interaction \
 && composer check-platform-reqs --no-dev \
 && for e in pdo_pgsql gd mbstring "Zend OPcache"; do php -m | grep -qxF "$e" || { echo "ขาดส่วนขยาย PHP: $e" >&2; exit 1; }; done

FROM base AS runtime
WORKDIR /var/www/html
COPY --from=vendor --chown=www-data:www-data /var/www/html ./
COPY --chown=root:root app/ready.php /usr/local/bin/ready.php
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache && chmod -R <<เติม b2perm: สิทธิ์ของ storage: เจ้าของเขียนได้ กลุ่มอ่านได้ คนอื่นไม่มีสิทธิ์ (ห้าม 777)>> storage bootstrap/cache
USER <<เติม b2user: ผู้ใช้ที่รัน php-fpm (ไม่ใช่ root)>>
EXPOSE 9000
CMD ["sh", "-c", "php artisan optimize && exec php-fpm"]
