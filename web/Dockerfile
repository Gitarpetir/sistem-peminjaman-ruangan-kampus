FROM dunglas/frankenphp:1-php8.4 AS pustaka
RUN install-php-extensions gd intl opcache pdo_mysql zip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY . .
RUN composer dump-autoload --no-dev --optimize

FROM node:24-slim AS tampilan
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY --from=pustaka /app/vendor/laravel/framework/src/Illuminate/Pagination vendor/laravel/framework/src/Illuminate/Pagination
COPY vite.config.js ./
COPY public public
COPY resources resources
RUN npm run build

FROM pustaka
RUN rm /usr/bin/composer && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY server/php.ini "$PHP_INI_DIR/conf.d/aplikasi.ini"
COPY --from=tampilan /app/public/build public/build
CMD ["sh", "server/mulai.sh"]
