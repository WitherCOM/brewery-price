FROM dunglas/frankenphp:1-php8.5-alpine AS php-base
RUN cp $PHP_INI_DIR/php.ini-production $PHP_INI_DIR/php.ini && \
    install-php-extensions \
	    bcmath \
    	pdo_mysql \
    	pdo_sqlite \
    	pdo_pgsql \
	    pcntl \
        redis \
        zip \
	    intl \
        exif \
	    gd

FROM php-base AS app-builder
WORKDIR /app
COPY . .
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apk add --no-cache nodejs npm
RUN composer install --no-ansi --no-dev --no-interaction --no-plugins --no-progress --optimize-autoloader --no-scripts
RUN npm install --no-package-lock && npm run build

FROM php-base
COPY --from=app-builder /app /app
