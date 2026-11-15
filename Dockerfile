FROM dunglas/frankenphp:1.13-php8.3-alpine as builder
WORKDIR /app
COPY . .
RUN apk add npm
RUN composer install --no-ansi --no-dev --no-interaction --no-plugins --no-progress --optimize-autoloader --no-scripts
RUN npm install --no-package-lock && npm run build

FROM dunglas/frankenphp:1.13-php8.3-alpine
COPY --from=builder /app /app
