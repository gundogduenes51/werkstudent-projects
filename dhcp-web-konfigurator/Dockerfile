FROM php:8.2-apache

RUN docker-php-ext-install mysqli pdo_mysql \
    && mkdir -p /var/www/log \
    && chown -R www-data:www-data /var/www/log

# PHP-Fehler nicht im Browser ausgeben (sonst brechen Redirects), sondern ins Container-Log
RUN { echo 'display_errors=Off'; echo 'log_errors=On'; echo 'error_log=/dev/stderr'; \
      echo 'error_reporting=E_ALL & ~E_DEPRECATED'; } > /usr/local/etc/php/conf.d/app.ini

COPY --chown=www-data:www-data . /var/www/html/
