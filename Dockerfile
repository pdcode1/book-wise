FROM php:8.4-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends $PHPIZE_DEPS libsqlite3-dev libssl-dev \
    && docker-php-ext-install pdo_sqlite \
    && pecl install mongodb \
    && docker-php-ext-enable mongodb \
    && apt-get purge -y --auto-remove $PHPIZE_DEPS \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY . .

EXPOSE 8000

CMD ["php", "-S", "0.0.0.0:8000", "index.php"]
