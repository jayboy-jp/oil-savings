FROM php:8.4-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod headers

COPY app.ini /usr/local/etc/php/conf.d/app.ini
# The zz- prefix makes this load after Debian's security.conf, so it wins.
COPY apache.conf /etc/apache2/conf-available/zz-app.conf
RUN a2enconf zz-app
