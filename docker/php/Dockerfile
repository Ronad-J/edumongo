FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        libssl-dev pkg-config git unzip ca-certificates \
    && rm -rf /var/lib/apt/lists/*

ARG MONGODB_EXT_VERSION=1.21.6
RUN curl -fsSL "https://pecl.php.net/get/mongodb-${MONGODB_EXT_VERSION}.tgz" -o /tmp/mongodb.tgz \
    || curl -fsSL "https://github.com/mongodb/mongo-php-driver/releases/download/${MONGODB_EXT_VERSION}/mongodb-${MONGODB_EXT_VERSION}.tgz" -o /tmp/mongodb.tgz \
    && mkdir -p /tmp/mongodb \
    && tar -xzf /tmp/mongodb.tgz -C /tmp/mongodb --strip-components=1 \
    && docker-php-ext-configure /tmp/mongodb \
    && docker-php-ext-install -j"$(nproc)" /tmp/mongodb \
    && docker-php-ext-enable mongodb \
    && a2enmod rewrite \
    && rm -rf /tmp/mongodb /tmp/mongodb.tgz

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
