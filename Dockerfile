FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql \
    && a2enmod rewrite status

COPY app/public/ /var/www/html/
COPY app/src/ /var/www/src/
COPY docker/apache-status.conf /etc/apache2/conf-available/apache-status.conf

RUN a2enconf apache-status \
    && chown -R www-data:www-data /var/www/html /var/www/src

EXPOSE 80
