# syntax=docker/dockerfile:1

# 1-bosqich: Composer bog'liqliklari, dev paketlarsiz
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist \
    --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts --no-interaction \
 && rm -rf tests phpunit.xml docker Dockerfile docker-compose.yml Makefile README.md .git \
 && find vendor -type d \( -name tests -o -name Tests -o -name docs \) -prune -exec rm -rf {} + \
 && find vendor -type f \( -name '*.md' -o -name 'phpunit*.xml*' \) -delete \
 && find vendor/nesbot/carbon/src/Carbon/Lang -type f ! -name 'en*' ! -name 'uz*' ! -name 'ru*' -delete

# 2-bosqich: production image (root'siz, Alpine)
FROM php:8.6-fpm-alpine AS production
RUN apk add --no-cache libpq \
 && apk add --no-cache --virtual .build-deps postgresql-dev \
 && docker-php-ext-install pdo_pgsql opcache \
 && apk del .build-deps \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && { \
      echo 'opcache.enable=1'; \
      echo 'opcache.validate_timestamps=0'; \
      echo 'opcache.memory_consumption=64'; \
      echo 'expose_php=Off'; \
    } > "$PHP_INI_DIR/conf.d/zz-app.ini"
WORKDIR /var/www/html
COPY --from=vendor /app ./
COPY --chmod=755 docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
# .env image ichiga kirmaydi: sozlamalar env orqali keladi.
# config:cache build paytida emas, entrypoint.sh da bajariladi.
# Kod root'ga tegishli va faqat o'qiladi; yoziladigan joy faqat storage va bootstrap/cache.
# Windows'dan kelgan fayl ruxsatlari (dr-xr-xr-x) ham shu yerda tuzatiladi.
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && find . -type d -exec chmod 755 {} + \
 && find . -type f -exec chmod 644 {} + \
 && chown -R www-data:www-data storage bootstrap/cache
USER www-data
RUN php artisan package:discover --ansi
EXPOSE 9000
ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]

# 3-bosqich: testlar uchun (dev paketlar bilan), production'ga kirmaydi
FROM production AS test
ENV COMPOSER_HOME=/tmp/composer
USER root
RUN chown -R www-data:www-data /var/www/html
USER www-data
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --prefer-dist --no-interaction --no-scripts \
 && php artisan package:discover --ansi
COPY --chown=www-data:www-data tests tests
COPY --chown=www-data:www-data phpunit.xml ./
# `artisan test` .env faylini o'qiydi; sozlamalar env orqali keladi, shuning uchun fayl bo'sh.
RUN touch .env
CMD ["php", "artisan", "test"]
