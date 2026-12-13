FROM php:8.3-apache

RUN apt-get update && apt-get install -y \
    libpq-dev \
    libzip-dev \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
   libicu-dev \
    curl \
    nano \
    openssl \
    && docker-php-ext-install pdo pdo_pgsql zip gd mbstring xml bcmath intl \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite ssl headers

# PHP sin anunciar su versión ni mostrar errores en pantalla (van al log)
RUN { echo 'expose_php = Off'; echo 'display_errors = Off'; echo 'log_errors = On'; echo 'session.cookie_httponly = 1'; echo 'session.use_strict_mode = 1'; } > /usr/local/etc/php/conf.d/zz-seguridad.ini

RUN mkdir -p /etc/ssl/certs /etc/ssl/private \
    && chmod 755 /etc/ssl/private \
    && chown www-data:www-data /etc/ssl/private 

RUN openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
    -keyout /etc/ssl/private/server.key \
    -out /etc/ssl/certs/server.crt \
    -subj "/CN=localhost" \
    -addext "subjectAltName=DNS:localhost,IP:127.0.0.1" \
    && chown www-data:www-data /etc/ssl/private/server.key /etc/ssl/certs/server.crt \
    && chmod 600 /etc/ssl/private/server.key \
    && chmod 644 /etc/ssl/certs/server.crt \
    && ls -l /etc/ssl/private/server.key /etc/ssl/certs/server.crt

RUN chown www-data:www-data /etc/ssl/private/server.key /etc/ssl/certs/server.crt \
    && chmod 600 /etc/ssl/private/server.key \
    && chmod 644 /etc/ssl/certs/server.crt

# Instalar Node.js 22 (LTS; Node 20 quedó sin soporte en abril de 2026)
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y nodejs \
    && npm install -g npm

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/laravel.conf /etc/apache2/sites-available/000-default.conf
RUN a2ensite 000-default.conf

# Word Dir
WORKDIR /var/www/html

COPY composer.json composer.lock package.json package-lock.json* ./

ARG RUN_COMPOSER_INSTALL=true
ARG RUN_NPM_INSTALL=true
# En producción: COMPOSER_NO_DEV=true (sin herramientas de desarrollo ni pruebas)
ARG COMPOSER_NO_DEV=false

RUN if [ "$RUN_COMPOSER_INSTALL" = "true" ]; then \
        if [ "$COMPOSER_NO_DEV" = "true" ]; then NODEV="--no-dev"; else NODEV=""; fi; \
        composer install --no-scripts --no-interaction --optimize-autoloader $NODEV; \
    fi


# Copiar el resto del proyecto
COPY . .

RUN if [ "$RUN_NPM_INSTALL" = "true" ]; then \
        npm install && npm run build; \
    fi



# Solo las carpetas donde la app escribe (un chown -R de todo duplicaba vendor y node_modules en otra capa)
RUN mkdir -p /var/www/html/bootstrap/cache /var/www/.config/psysh /var/www/html/storage /var/www/html/public/fotos /var/www/html/public/assets/images \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/fotos /var/www/html/public/assets/images /var/www/.config/psysh \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache /var/www/.config/psysh

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

USER www-data

EXPOSE 443

# Start Apache
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
