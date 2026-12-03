FROM composer:2 AS composer
FROM php:8.4-apache
WORKDIR /var/www/html
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip libzip-dev \
    && docker-php-ext-install pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock artisan ./
COPY app app
COPY bootstrap bootstrap
COPY config config
COPY database database
COPY public public
COPY resources resources
COPY routes routes
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache
COPY deploy/demo/apache.conf /etc/apache2/sites-available/000-default.conf
RUN printf 'ServerTokens Prod\nServerName localhost\n' > /etc/apache2/conf-available/opus-demo.conf \
    && a2enconf opus-demo \
    && printf 'expose_php=Off\ndisplay_errors=Off\nlog_errors=On\n' > /usr/local/etc/php/conf.d/opus-demo.ini
ENV APP_ENV=production APP_DEBUG=false OPUS_DEMO_READ_ONLY=true
HEALTHCHECK --interval=10s --timeout=5s --retries=12 CMD php -r '$c = stream_context_create(["http" => ["timeout" => 3]]); $r = @file_get_contents("http://127.0.0.1/catalogue", false, $c); exit(is_string($r) && str_contains($r, "Demonstração de consulta do catálogo") ? 0 : 1);'
