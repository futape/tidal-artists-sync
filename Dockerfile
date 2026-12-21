FROM php:8.4-cli-trixie AS build

RUN apt-get update && \
    apt-get install -y unzip

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

USER www-data
WORKDIR /app

COPY composer.json composer.lock .
COPY [v]endor vendor

RUN composer install --no-dev --no-autoloader --ignore-platform-req=ext-intl

COPY . .

RUN composer dump-autoload --optimize

FROM php:8.4-cli-trixie AS cron

RUN apt-get update && \
    apt-get install -y libicu-dev && \
    docker-php-ext-install -j$(nproc) intl

# Latest releases available at https://github.com/aptible/supercronic/releases
ARG SUPERCRONIC_URL=https://github.com/aptible/supercronic/releases/download/v0.2.52/supercronic-linux-amd64
ARG SUPERCRONIC_SHA1SUM=ceb24d8f00dd413eae87e7ff0b3b10d065acbf98
ARG SUPERCRONIC=supercronic-linux-amd64

RUN curl -fsSLO "$SUPERCRONIC_URL" && \
    echo "${SUPERCRONIC_SHA1SUM}  ${SUPERCRONIC}" | sha1sum -c - && \
    chmod +x "$SUPERCRONIC" && \
    mv "$SUPERCRONIC" /usr/local/bin/supercronic

USER www-data
WORKDIR /app

COPY --from=build --exclude=public /app .

RUN mkdir -p /app/var

ENTRYPOINT ["supercronic"]
CMD []

FROM php:8.4-apache-trixie AS web

RUN apt-get update && \
    apt-get install -y libicu-dev && \
    docker-php-ext-install -j$(nproc) intl

ENV APACHE_DOCUMENT_ROOT=/app/public

RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf && \
    sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf && \
    mv "${PHP_INI_DIR}/php.ini-production" "${PHP_INI_DIR}/php.ini"

USER www-data
WORKDIR /app

COPY --from=build --exclude=bin /app .

RUN mkdir -p /app/var
