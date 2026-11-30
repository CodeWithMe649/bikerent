# Optional: lets hosts that need Docker (e.g. Render) run this PHP app. Connect it to an external MySQL via env vars.
FROM php:8.2-apache
RUN docker-php-ext-install pdo pdo_mysql && a2enmod rewrite headers
COPY . /var/www/html/
RUN printf '<Directory /var/www/html>\nAllowOverride All\n</Directory>\n' > /etc/apache2/conf-enabled/override.conf
