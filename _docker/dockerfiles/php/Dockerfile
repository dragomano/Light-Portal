ARG PHP_VERSION=8.2

FROM php:${PHP_VERSION}-fpm

COPY dockerfiles/php/php.ini /usr/local/etc/php/conf.d/99-overrides.ini

RUN apt-get update && apt-get install -y \
    unzip \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libicu-dev \
    curl \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql mysqli gd zip intl

RUN mkdir -p /var/www/html

ARG SMF_VERSION

SHELL ["/bin/bash", "-o", "pipefail", "-c"]

COPY dockerfiles/php/download-smf.sh /usr/local/bin/download-smf.sh
COPY dockerfiles/php/install-smf-languages.sh /usr/local/bin/install-smf-languages.sh
COPY dockerfiles/downloads/ /tmp/smf-downloads/

RUN set -eux; \
    SMF_VERSION_DASH="${SMF_VERSION//./-}"; \
    sh /usr/local/bin/download-smf.sh "smf_${SMF_VERSION_DASH}_install.zip" /tmp/smf.zip \
    && unzip /tmp/smf.zip -d /var/www/html \
    && rm /tmp/smf.zip

RUN set -eux; \
    SMF_VERSION_DASH="${SMF_VERSION//./-}"; \
    sh /usr/local/bin/install-smf-languages.sh "$SMF_VERSION_DASH" /var/www/html

RUN curl --fail --show-error -L --retry 5 --retry-delay 5 --max-time 300 \
    -o /tmp/light_portal.tgz "https://github.com/dragomano/Light-Portal/releases/download/v3.0.2/light_portal_3.0.2_dev_edition.tgz" \
    && cp /tmp/light_portal.tgz /var/www/html/Packages/light_portal.tgz \
    && tar -xzf /tmp/light_portal.tgz -C /var/www/html --wildcards "Sources/*" "Themes/*" "portal.php" \
    && ls -l /var/www/html \
    && ls -l /var/www/html/Sources /var/www/html/Themes /var/www/html/portal.php \
    && rm /tmp/light_portal.tgz

RUN rm -f /var/www/html/install.php \
    /var/www/html/install_2-1_mysql.sql \
    /var/www/html/install_2-1_postgresql.sql \
    /var/www/html/Settings.php \
    /var/www/html/Settings_bak.php

COPY dockerfiles/Settings.php /var/www/html/Settings.php
COPY dockerfiles/Settings.php /var/www/html/Settings_bak.php

RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html
