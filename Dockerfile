FROM php:8.3-apache
RUN docker-php-ext-install mysqli && a2enmod rewrite headers setenvif
COPY deployment/apache.conf /etc/apache2/conf-enabled/datass.conf
COPY . /var/www/html/
RUN rm /var/www/html/api/.htaccess \
    && mkdir -p /var/www/html/uploads/fichas/adjuntos \
    && chown -R www-data:www-data /var/www/html/uploads/fichas
