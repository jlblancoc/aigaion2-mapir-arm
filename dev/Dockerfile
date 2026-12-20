# Test and development image. It mirrors the production PHP version and the
# extensions the application can use.
ARG PHP_VERSION=8.4
FROM php:${PHP_VERSION}-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends \
      libfreetype6-dev libicu-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libzip-dev poppler-utils \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" calendar exif gd gettext intl mysqli zip \
 && rm -rf /var/lib/apt/lists/*

# PHP errors go to the container log, never into the pages under test
RUN { echo 'date.timezone = UTC'; \
      echo 'display_errors = Off'; \
      echo 'log_errors = On'; \
      echo 'error_log = /dev/stderr'; \
      echo 'upload_max_filesize = 2M'; \
      echo 'post_max_size = 8M'; } > /usr/local/etc/php/conf.d/aigaion.ini

COPY apache-aigaion.conf /etc/apache2/conf-enabled/aigaion.conf
COPY entrypoint.sh /usr/local/bin/aigaion-entrypoint
ENTRYPOINT ["aigaion-entrypoint"]
CMD ["apache2-foreground"]
