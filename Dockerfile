FROM php:8.2-apache
RUN apt-get update && apt-get install -y libpng-dev libjpeg-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install pdo pdo_mysql gd \
    && a2enmod rewrite headers

COPY . /var/www/
COPY docker-php.ini /usr/local/etc/php/conf.d/bikerent.ini

RUN sed -i 's|/var/www/html|/var/www/frontend|g' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/frontend>\nAllowOverride All\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/bikerent.conf \
    && a2enconf bikerent \
    && mkdir -p /var/www/frontend/uploads/bikes /var/www/frontend/uploads/ids \
    && chown -R www-data:www-data /var/www/frontend/uploads \
    && chmod -R 775 /var/www/frontend/uploads
